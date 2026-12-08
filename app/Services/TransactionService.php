<?php

namespace App\Services;

use App\Enums\Direction;
use App\Enums\NotificationEvent;
use App\Enums\TransactionType;
use App\Events\CardLimitReached;
use App\Events\LargeTransactionCreated;
use App\Events\TransferCompleted;
use App\Models\Account;
use App\Models\NotificationSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Bn;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TransactionService
{
    public function cashIn(User $user, array $data): Transaction
    {
        $type = TransactionType::from($data['type'] ?? TransactionType::Income->value);

        if ($type->direction() !== Direction::In) {
            throw new InvalidArgumentException("[{$type->value}] is not a cash-in type.");
        }

        return $this->record($user, $type, [...$data, 'to_account_id' => null]);
    }

    public function cashOut(User $user, array $data): Transaction
    {
        $type = TransactionType::from($data['type'] ?? TransactionType::Expense->value);

        if ($type->direction() !== Direction::Out || $type === TransactionType::CardPayment) {
            throw new InvalidArgumentException("[{$type->value}] is not a cash-out type.");
        }

        return $this->record($user, $type, [...$data, 'to_account_id' => null]);
    }

    /**
     * Creates a transaction and moves the money. Used directly by TransferService.
     */
    public function record(User $user, TransactionType $type, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $type, $data) {
            $txn = new Transaction;
            $txn->user_id = $user->id;
            $this->fill($txn, $type, $data);

            $accounts = $this->lockAccounts($user->id, $this->touchedAccounts($txn));
            $this->assertSameBook($txn, $accounts);
            $txn->book_id = $accounts[$txn->account_id]->book_id;

            $usedBefore = $accounts->map(fn (Account $a) => $a->used());
            $this->applyDeltas($accounts, $this->effects($txn));

            $txn->ref_no = $this->nextRefNo($txn->txn_at);
            $txn->save();

            $this->dispatchEvents($user, $txn);
            $this->checkCardLimits($accounts, $usedBefore);

            return $txn;
        });
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            $txn = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            $oldEffects = $this->effects($txn);
            $oldAccounts = $this->touchedAccounts($txn);

            $type = TransactionType::from($data['type'] ?? $txn->type->value);
            $this->fill($txn, $type, $data + ['attachment' => $txn->attachment]);

            $accounts = $this->lockAccounts($txn->user_id, [...$oldAccounts, ...$this->touchedAccounts($txn)]);
            $this->assertSameBook($txn, $accounts);
            $txn->book_id = $accounts[$txn->account_id]->book_id;

            $deltas = $this->effects($txn);
            foreach ($oldEffects as $accountId => $delta) {
                $deltas[$accountId] = Money::sub($deltas[$accountId] ?? '0', $delta);
            }

            $this->applyDeltas($accounts, $deltas);
            $txn->save();

            return $txn;
        });
    }

    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $txn = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();

            $accounts = $this->lockAccounts($txn->user_id, $this->touchedAccounts($txn));
            $reverse = array_map(fn (string $d) => Money::mul($d, -1), $this->effects($txn));

            $this->applyDeltas($accounts, $reverse);
            $txn->delete();
        });
    }

    private function fill(Transaction $txn, TransactionType $type, array $data): void
    {
        $amount = Money::normalize($data['amount'] ?? '0');

        if (Money::cmp($amount, '0') <= 0) {
            throw ValidationException::withMessages(['amount' => 'টাকার পরিমাণ শূন্যের বেশি হতে হবে।']);
        }

        $toAccountId = $data['to_account_id'] ?? null;
        $contactId = $data['contact_id'] ?? null;

        if ($toAccountId !== null && (int) $toAccountId === (int) $data['account_id']) {
            throw ValidationException::withMessages(['to_account_id' => 'একই ওয়ালেটে ট্রান্সফার করা যায় না।']);
        }

        if ($type->requiresContact() && ! $contactId) {
            throw ValidationException::withMessages(['contact_id' => 'কার সাথে লেনদেন, সেটা বাছাই করুন।']);
        }

        $txn->fill([
            'type' => $type,
            'direction' => $type->direction(),
            'account_id' => (int) $data['account_id'],
            'to_account_id' => $toAccountId ? (int) $toAccountId : null,
            'contact_id' => $toAccountId ? null : ($contactId ? (int) $contactId : null),
            'category_id' => $data['category_id'] ?? null,
            'purpose_id' => $data['purpose_id'] ?? null,
            'loan_id' => array_key_exists('loan_id', $data) ? $data['loan_id'] : $txn->loan_id,
            'amount' => $amount,
            'txn_at' => isset($data['txn_at']) ? Carbon::parse($data['txn_at']) : ($txn->txn_at ?? now()),
            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
            'attachment' => $data['attachment'] ?? null,
            'client_uuid' => $data['client_uuid'] ?? $txn->client_uuid,
        ]);
    }

    /** @return list<int> */
    private function touchedAccounts(Transaction $txn): array
    {
        return array_values(array_filter([$txn->account_id, $txn->to_account_id]));
    }

    /**
     * Balance change per account id, as decimal strings.
     *
     * @return array<int, string>
     */
    private function effects(Transaction $txn): array
    {
        $amount = (string) $txn->amount;
        $deltas = [$txn->account_id => $txn->direction === Direction::In ? $amount : Money::mul($amount, -1)];

        if ($txn->to_account_id) {
            $deltas[$txn->to_account_id] = Money::add($deltas[$txn->to_account_id] ?? '0', $amount);
        }

        return $deltas;
    }

    /**
     * Locks the rows in id order so two concurrent requests cannot deadlock.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Account>
     */
    private function lockAccounts(int $userId, array $ids): Collection
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        $accounts = Account::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->where('user_id', $userId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($accounts->count() !== count($ids)) {
            throw ValidationException::withMessages(['account_id' => 'ওয়ালেটটি পাওয়া যায়নি।']);
        }

        return $accounts;
    }

    private function assertSameBook(Transaction $txn, Collection $accounts): void
    {
        $from = $accounts[$txn->account_id];

        if (! $from->is_active && ! $txn->exists) {
            throw ValidationException::withMessages(['account_id' => 'এই ওয়ালেটটি বন্ধ করা আছে।']);
        }

        if ($txn->to_account_id) {
            $to = $accounts[$txn->to_account_id];

            if ($to->book_id !== $from->book_id) {
                throw ValidationException::withMessages(['to_account_id' => 'দুটি ওয়ালেট একই খাতার হতে হবে।']);
            }

            if ($txn->type === TransactionType::CardPayment && ! $to->isCreditCard()) {
                throw ValidationException::withMessages(['to_account_id' => 'একটি ক্রেডিট কার্ড বাছাই করুন।']);
            }
        }
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  array<int, string>  $deltas
     */
    private function applyDeltas(Collection $accounts, array $deltas): void
    {
        foreach ($deltas as $accountId => $delta) {
            if (Money::cmp($delta, '0') === 0) {
                continue;
            }

            $account = $accounts[$accountId];
            $newBalance = Money::add((string) $account->balance, $delta);

            if (Money::isNegative($delta) && Money::cmp($newBalance, $account->minimumBalance()) < 0) {
                throw ValidationException::withMessages(['amount' => $this->insufficientMessage($account)]);
            }

            $account->balance = $newBalance;
            $account->save();
        }
    }

    private function insufficientMessage(Account $account): string
    {
        if ($account->isCreditCard()) {
            return "{$account->name}-এর লিমিট পার হয়ে যাবে। বাকি লিমিট ".Bn::money($account->available()).'।';
        }

        return "{$account->name}-এ যথেষ্ট টাকা নেই। ব্যালেন্স ".Bn::money($account->balance).'।';
    }

    /** "GH-20261207-0001", numbered per day of the transaction. */
    private function nextRefNo(Carbon $at): string
    {
        $prefix = 'GH-'.$at->copy()->setTimezone(config('app.timezone'))->format('Ymd').'-';

        $last = Transaction::withoutGlobalScopes()
            ->where('ref_no', 'like', $prefix.'%')
            ->orderByDesc('ref_no')
            ->lockForUpdate()
            ->value('ref_no');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Fires once when a card's usage crosses the alert line. */
    private function checkCardLimits(Collection $accounts, Collection $usedBefore): void
    {
        foreach ($accounts as $id => $account) {
            if (! $account->isCreditCard() || Money::cmp((string) ($account->credit_limit ?? '0'), '0') <= 0) {
                continue;
            }

            $line = Money::normalize(bcmul((string) $account->credit_limit, (string) (CardService::ALERT_PERCENT / 100), 2));

            if (Money::cmp($usedBefore[$id], $line) < 0 && Money::cmp($account->used(), $line) >= 0) {
                event(new CardLimitReached($account, Money::percent($account->used(), (string) $account->credit_limit)));
            }
        }
    }

    private function dispatchEvents(User $user, Transaction $txn): void
    {
        if ($txn->type === TransactionType::Transfer) {
            event(new TransferCompleted($txn));

            return;
        }

        $threshold = NotificationSetting::ownedBy($user)
            ->where('event_key', NotificationEvent::LargeTransaction->value)
            ->value('threshold_amount') ?? NotificationEvent::LargeTransaction->defaults()['threshold_amount'];

        if (Money::cmp((string) $txn->amount, (string) $threshold) >= 0) {
            event(new LargeTransactionCreated($txn));
        }
    }
}
