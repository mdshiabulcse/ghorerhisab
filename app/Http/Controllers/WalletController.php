<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Http\Requests\WalletRequest;
use App\Models\Account;
use App\Services\BookService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly BookService $books,
    ) {
    }

    public function index(Request $request): Response
    {
        $book = $this->books->current($request->user());

        return Inertia::render('Wallets/Index', [
            'wallets' => Account::where('book_id', $book->id)->ordered()->get()->map(fn (Account $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'type' => $a->type->value,
                'type_label' => $a->type->label(),
                'balance' => (string) $a->balance,
                'credit_limit' => $a->credit_limit !== null ? (string) $a->credit_limit : null,
                'is_active' => $a->is_active,
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Wallets/Form', [
            'wallet' => null,
            'types' => AccountType::options(),
            'startType' => AccountType::tryFrom((string) $request->query('type'))?->value,
        ]);
    }

    public function store(WalletRequest $request): RedirectResponse
    {
        $wallet = $this->wallets->create($request->user(), $this->books->current($request->user()), $request->validated());

        return $wallet->isCreditCard()
            ? to_route('cards.show', $wallet->id)->with('success', 'নতুন কার্ড যোগ হয়েছে।')
            : to_route('wallets.index')->with('success', 'নতুন ওয়ালেট যোগ হয়েছে।');
    }

    public function edit(Account $account): Response
    {
        Gate::authorize('update', $account);

        return Inertia::render('Wallets/Form', [
            'wallet' => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'balance' => (string) $account->balance,
                'credit_limit' => $account->credit_limit !== null ? (string) $account->credit_limit : null,
                'is_active' => $account->is_active,
                'has_transactions' => $account->hasTransactions(),
                'card_issuer' => $account->card_issuer,
                'card_last4' => $account->card_last4,
                'statement_day' => $account->statement_day,
                'due_day' => $account->due_day,
            ],
            'types' => AccountType::options(),
        ]);
    }

    public function update(WalletRequest $request, Account $account): RedirectResponse
    {
        $this->wallets->update($account, $request->validated());

        return to_route('wallets.index')->with('success', 'ওয়ালেট আপডেট হয়েছে।');
    }

    public function destroy(Account $account): RedirectResponse
    {
        Gate::authorize('delete', $account);

        $deleted = $this->wallets->delete($account);

        return to_route('wallets.index')->with('success', $deleted ? 'ওয়ালেট মুছে ফেলা হয়েছে।' : 'লেনদেন আছে বলে ওয়ালেটটি বন্ধ করা হয়েছে।');
    }
}
