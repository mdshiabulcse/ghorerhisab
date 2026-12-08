<?php

namespace App\Services;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Connection;
use App\Models\Contact;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ContactService
{
    public function create(User $user, array $data): Contact
    {
        return Contact::create([
            ...$this->attributes($data),
            ...$this->linkAttributes($user, $data['linked_user_id'] ?? null),
            'user_id' => $user->id,
        ]);
    }

    public function update(Contact $contact, array $data): Contact
    {
        $contact->update([
            ...$this->attributes($data),
            ...$this->linkAttributes($contact->user, $data['linked_user_id'] ?? null, $contact),
        ]);

        return $contact;
    }

    /**
     * Accepted family/friends the user may attach to a contact.
     * Labels use the other person's real account name — never edited from this screen.
     *
     * @return list<array{value: int, label: string, phone: ?string, relation: ?string, connection_id: int}>
     */
    public function linkableUsers(User $user): array
    {
        return Connection::query()
            ->accepted()
            ->forUser($user)
            ->with(['requester', 'addressee', 'requesterRelation', 'addresseeRelation'])
            ->orderBy('id')
            ->get()
            ->map(function (Connection $connection) use ($user) {
                $other = $connection->otherUser($user);
                $relation = $connection->relationFor($user)?->name;

                return [
                    'value' => $other->id,
                    'label' => collect([$other->name, $relation, $other->phone])->filter()->implode(' · '),
                    'phone' => $other->phone,
                    'relation' => $relation,
                    'connection_id' => $connection->id,
                ];
            })
            ->values()
            ->all();
    }

    public function delete(Contact $contact): void
    {
        if (Transaction::withTrashed()->withoutGlobalScope(UserScope::class)->where('contact_id', $contact->id)->exists()) {
            throw ValidationException::withMessages(['contact' => 'এই মানুষের সাথে লেনদেন আছে, তাই মুছে ফেলা যাবে না।']);
        }

        $contact->delete();
    }

    /**
     * Totals per person: given/received in the year, open loans (all time), and money given by purpose.
     *
     * @return list<array<string, mixed>>
     */
    public function summaries(User $user, int $year): array
    {
        $from = Carbon::create($year, 1, 1, 0, 0, 0, config('app.timezone'));
        $to = $from->copy()->addYear();

        $contacts = Contact::ownedBy($user)->with(['relationType', 'linkedUser'])->orderBy('id')->get();

        $base = fn () => Transaction::query()
            ->withoutGlobalScope(UserScope::class)
            ->where('transactions.user_id', $user->id)
            ->whereNotNull('transactions.contact_id');

        $totals = $base()
            ->selectRaw('contact_id')
            ->selectRaw("SUM(CASE WHEN direction = 'out' AND txn_at >= ? AND txn_at < ? THEN amount ELSE 0 END) AS given", [$from, $to])
            ->selectRaw("SUM(CASE WHEN direction = 'in' AND txn_at >= ? AND txn_at < ? THEN amount ELSE 0 END) AS received", [$from, $to])
            ->selectRaw('SUM(CASE WHEN type = ? THEN amount WHEN type = ? THEN -amount ELSE 0 END) AS receivable', [TransactionType::LoanGiven->value, TransactionType::LoanReceive->value])
            ->selectRaw('SUM(CASE WHEN type = ? THEN amount WHEN type = ? THEN -amount ELSE 0 END) AS payable', [TransactionType::LoanTaken->value, TransactionType::LoanRepay->value])
            ->groupBy('contact_id')
            ->get()
            ->keyBy('contact_id');

        $byPurpose = $base()
            ->leftJoin('purposes', 'purposes.id', '=', 'transactions.purpose_id')
            ->where('transactions.direction', Direction::Out->value)
            ->whereIn('transactions.type', [TransactionType::Transfer->value, TransactionType::Expense->value])
            ->where('transactions.txn_at', '>=', $from)
            ->where('transactions.txn_at', '<', $to)
            ->selectRaw('transactions.contact_id, purposes.name AS purpose, SUM(transactions.amount) AS total')
            ->groupBy('transactions.contact_id', 'purposes.name')
            ->get()
            ->groupBy('contact_id');

        return $contacts->map(function (Contact $contact) use ($totals, $byPurpose) {
            $t = $totals->get($contact->id);
            $given = Money::normalize((string) ($t->given ?? '0'));

            $purposes = collect($byPurpose->get($contact->id, []))
                ->map(fn ($row) => ['name' => $row->purpose ?? 'অন্যান্য', 'amount' => Money::normalize((string) $row->total)])
                ->groupBy('name')
                ->map(fn ($rows, $name) => ['name' => $name, 'amount' => Money::sum($rows->pluck('amount'))])
                ->sortByDesc(fn ($p) => (float) $p['amount'])
                ->values();

            $purposeTotal = Money::sum($purposes->pluck('amount'));

            return [
                'id' => $contact->id,
                'name' => $contact->name,
                'short_name' => $contact->short_name,
                'phone' => $contact->phone,
                'note' => $contact->note,
                'relation' => $contact->relationType?->name,
                'group' => $contact->relationType?->group?->value ?? 'other',
                'linked' => $contact->isLinked(),
                'linked_user_id' => $contact->linked_user_id,
                'linked_user_name' => $contact->linkedUser?->name,
                'given' => $given,
                'received' => Money::normalize((string) ($t->received ?? '0')),
                'receivable' => Money::normalize((string) ($t->receivable ?? '0')),
                'payable' => Money::normalize((string) ($t->payable ?? '0')),
                'purposes' => $purposes->map(fn ($p) => [...$p, 'percent' => Money::percent($p['amount'], $purposeTotal)])->all(),
            ];
        })->all();
    }

    private function attributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'relation_type_id' => $data['relation_type_id'] ?? null,
            'phone' => Phone::normalize($data['phone'] ?? null),
            'note' => $data['note'] ?? null,
        ];
    }

    /** @return array{linked_user_id: ?int, connection_id: ?int} */
    private function linkAttributes(User $user, mixed $linkedUserId, ?Contact $current = null): array
    {
        if ($linkedUserId === null || $linkedUserId === '' || $linkedUserId === '0' || $linkedUserId === 0) {
            return ['linked_user_id' => null, 'connection_id' => null];
        }

        $linkedUserId = (int) $linkedUserId;

        if ($linkedUserId === (int) $user->id) {
            throw ValidationException::withMessages(['linked_user_id' => 'নিজের অ্যাকাউন্ট এখানে যোগ করা যাবে না।']);
        }

        $connection = Connection::query()
            ->accepted()
            ->forUser($user)
            ->with(['requester', 'addressee'])
            ->get()
            ->first(fn (Connection $c) => (int) $c->otherUser($user)->id === $linkedUserId);

        if (! $connection) {
            throw ValidationException::withMessages(['linked_user_id' => 'শুধু গ্রহণ করা পরিবার/বন্ধু অ্যাকাউন্ট বেছে নিতে পারবেন।']);
        }

        $taken = Contact::ownedBy($user)
            ->where('linked_user_id', $linkedUserId)
            ->when($current, fn ($q) => $q->where('id', '!=', $current->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['linked_user_id' => 'এই অ্যাকাউন্ট ইতিমধ্যে অন্য মানুষের সাথে যুক্ত।']);
        }

        return [
            'linked_user_id' => $linkedUserId,
            'connection_id' => $connection->id,
        ];
    }
}
