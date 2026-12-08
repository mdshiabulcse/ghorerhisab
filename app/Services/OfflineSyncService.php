<?php

namespace App\Services;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfflineSyncService
{
    public function __construct(
        private readonly TransactionService $transactions,
        private readonly TransferService $transfers,
        private readonly OfflineSnapshotService $snapshots,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return array{synced: list<array{client_uuid: string, id: int}>, skipped: list<string>, snapshot: array}
     */
    public function sync(User $user, array $entries): array
    {
        $synced = [];
        $skipped = [];

        foreach ($entries as $entry) {
            $uuid = (string) ($entry['client_uuid'] ?? '');
            if ($uuid === '' || ! Str::isUuid($uuid)) {
                throw ValidationException::withMessages(['entries' => 'প্রতিটি এন্ট্রিতে সঠিক client_uuid লাগবে।']);
            }

            $existing = Transaction::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('client_uuid', $uuid)
                ->first();

            if ($existing) {
                $skipped[] = $uuid;
                $synced[] = ['client_uuid' => $uuid, 'id' => $existing->id];

                continue;
            }

            $data = [
                'type' => $entry['type'],
                'amount' => $entry['amount'],
                'account_id' => $entry['account_id'],
                'to_account_id' => $entry['to_account_id'] ?? null,
                'contact_id' => $entry['contact_id'] ?? null,
                'category_id' => $entry['category_id'] ?? null,
                'purpose_id' => $entry['purpose_id'] ?? null,
                'txn_at' => $entry['txn_at'],
                'note' => $entry['note'] ?? null,
                'client_uuid' => $uuid,
            ];

            $txn = DB::transaction(fn () => $this->save($user, $data));
            $synced[] = ['client_uuid' => $uuid, 'id' => $txn->id];
        }

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'snapshot' => $this->snapshots->forUser($user),
        ];
    }

    private function save(User $user, array $data): Transaction
    {
        $type = TransactionType::from($data['type']);

        return match (true) {
            $type->direction() === Direction::In => $this->transactions->cashIn($user, $data),
            ! empty($data['to_account_id']) || $type === TransactionType::CardPayment => $this->transfers->toAccount($user, $data),
            $type === TransactionType::Transfer => $this->transfers->toContact($user, $data),
            default => $this->transactions->cashOut($user, $data),
        };
    }
}
