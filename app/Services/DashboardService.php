<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Book;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Support\Money;

class DashboardService
{
    public function __construct(
        private readonly StatementService $statements,
        private readonly LoanService $loans,
    ) {
    }

    public function forBook(Book $book): array
    {
        $wallets = Account::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->active()
            ->where('type', '!=', AccountType::CreditCard->value)
            ->ordered()
            ->get();

        $month = $this->statements->forPeriod($book, now()->startOfMonth(), now());

        $recent = Transaction::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->with(['account', 'toAccount', 'contact', 'category', 'purpose'])
            ->orderByDesc('txn_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return [
            'totalBalance' => Money::sum($wallets->pluck('balance')),
            'monthIn' => $month['totalIn'],
            'monthOut' => $month['totalOut'],
            'wallets' => $wallets->map(fn (Account $a) => ['id' => $a->id, 'name' => $a->name, 'balance' => (string) $a->balance])->all(),
            'recent' => $recent->map(fn (Transaction $t) => TransactionPresenter::row($t))->all(),
            'dueSummary' => $this->loans->dueSummary($book),
        ];
    }
}
