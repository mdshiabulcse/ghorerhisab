<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Book;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class StatementService
{
    /**
     * Statement for one book. With no wallet filter, transfers between the book's own wallets are
     * left out (they don't change the total), except card bill payments. With a wallet filter, money moved
     * into that wallet counts as in.
     *
     * @param  array{account_id?: int|null, contact_id?: int|null}  $filters
     * @return array{opening: string, closing: string, totalIn: string, totalOut: string, rows: list<array<string, mixed>>}
     */
    public function forPeriod(Book $book, CarbonInterface $from, CarbonInterface $to, array $filters = []): array
    {
        $accountId = $filters['account_id'] ?? null;
        $contactId = $filters['contact_id'] ?? null;
        [$signed, $bindings] = $this->signedExpression($accountId);

        $opening = Money::add(
            $this->openingBase($book, $accountId, $contactId),
            (string) ($this->baseQuery($book, $accountId, $contactId)
                ->where('transactions.txn_at', '<', $from)
                ->selectRaw("COALESCE(SUM({$signed}), 0) AS total", $bindings)
                ->value('total') ?? '0')
        );

        $transactions = $this->baseQuery($book, $accountId, $contactId)
            ->whereBetween('transactions.txn_at', [$from, $to])
            ->select('transactions.*')
            ->selectRaw("{$signed} AS signed_amount", $bindings)
            ->selectRaw("SUM({$signed}) OVER (ORDER BY transactions.txn_at, transactions.id) AS running_total", $bindings)
            ->with(['account', 'toAccount', 'contact', 'category', 'purpose'])
            ->orderBy('transactions.txn_at')
            ->orderBy('transactions.id')
            ->get();

        $totalIn = '0.00';
        $totalOut = '0.00';
        $rows = [];

        foreach ($transactions as $txn) {
            $amount = Money::normalize((string) $txn->signed_amount);
            $isIn = ! Money::isNegative($amount);

            $isIn ? $totalIn = Money::add($totalIn, $amount) : $totalOut = Money::add($totalOut, Money::abs($amount));

            $rows[] = [
                'id' => $txn->id,
                'ref_no' => $txn->ref_no,
                'txn_at' => $txn->txn_at->toIso8601String(),
                'title' => $txn->title(),
                'wallet' => $txn->account?->name,
                'contact' => $txn->contact?->short_name,
                'category' => $txn->category?->name,
                'direction' => $isIn ? 'in' : 'out',
                'amount' => Money::abs($amount),
                'running' => Money::add($opening, Money::normalize((string) $txn->running_total)),
            ];
        }

        return [
            'opening' => $opening,
            'closing' => Money::sub(Money::add($opening, $totalIn), $totalOut),
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'rows' => $rows,
        ];
    }

    /** @return array{0: string, 1: list<int>} */
    private function signedExpression(?int $accountId): array
    {
        if ($accountId) {
            return [
                "(CASE WHEN transactions.to_account_id = ? THEN transactions.amount WHEN transactions.direction = 'in' THEN transactions.amount ELSE -transactions.amount END)",
                [$accountId],
            ];
        }

        return ["(CASE WHEN transactions.direction = 'in' THEN transactions.amount ELSE -transactions.amount END)", []];
    }

    /**
     * Without a wallet filter the statement is cash-based: spending on a credit card is left out
     * (the card is a debt), and paying the card bill counts as money going out.
     */
    private function baseQuery(Book $book, ?int $accountId, ?int $contactId): Builder
    {
        $cardIds = $accountId ? [] : $this->cardIds($book);

        return Transaction::query()
            ->withoutGlobalScope(UserScope::class)
            ->where('transactions.user_id', $book->user_id)
            ->where('transactions.book_id', $book->id)
            ->when(
                $accountId,
                fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('transactions.account_id', $accountId)->orWhere('transactions.to_account_id', $accountId)),
                fn (Builder $q) => $q
                    ->when($cardIds, fn (Builder $c) => $c->whereNotIn('transactions.account_id', $cardIds))
                    ->where(fn (Builder $w) => $w->whereNull('transactions.to_account_id')
                        ->when($cardIds, fn (Builder $c) => $c->orWhereIn('transactions.to_account_id', $cardIds))),
            )
            ->when($contactId, fn (Builder $q) => $q->where('transactions.contact_id', $contactId));
    }

    /** Wallet opening balances; a person filter starts from zero. */
    private function openingBase(Book $book, ?int $accountId, ?int $contactId): string
    {
        if ($contactId) {
            return '0.00';
        }

        $sum = Account::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->when(
                $accountId,
                fn (Builder $q) => $q->whereKey($accountId),
                fn (Builder $q) => $q->where('type', '!=', AccountType::CreditCard->value),
            )
            ->sum('opening_balance');

        return Money::normalize((string) $sum);
    }

    /** @return list<int> */
    private function cardIds(Book $book): array
    {
        return Account::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->where('type', AccountType::CreditCard->value)
            ->pluck('id')
            ->all();
    }
}
