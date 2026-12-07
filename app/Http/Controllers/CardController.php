<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Account;
use App\Services\BookService;
use App\Services\CardService;
use App\Services\TransferService;
use App\Support\Bn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function __construct(
        private readonly CardService $cards,
        private readonly BookService $books,
    ) {
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $first = $this->cards->cards($this->books->current($request->user()))->first();

        return $first
            ? to_route('cards.show', $first->id)
            : Inertia::render('Cards/Show', ['card' => null, 'position' => 0, 'count' => 0, 'prevId' => null, 'nextId' => null, 'wallets' => [], 'now' => now()->format('Y-m-d\TH:i')]);
    }

    public function show(Request $request, Account $account): Response
    {
        Gate::authorize('view', $account);
        abort_unless($account->isCreditCard(), 404);

        $book = $this->books->current($request->user());
        $cards = $this->cards->cards($book)->values();
        $index = $cards->search(fn (Account $c) => $c->id === $account->id);
        $bill = $this->cards->bill($account);

        return Inertia::render('Cards/Show', [
            'card' => [
                'id' => $account->id,
                'name' => $account->name,
                'issuer' => $account->card_issuer,
                'last4' => $account->card_last4,
                'limit' => (string) ($account->credit_limit ?? '0'),
                'used' => $account->used(),
                'available' => $account->available(),
                'percent' => $this->cards->usagePercent($account),
                'alertPercent' => CardService::ALERT_PERCENT,
                'bill' => $bill ? [
                    'label' => $bill['label'],
                    'total' => $bill['total'],
                    'minimum' => $bill['minimum'],
                    'due' => Bn::shortDate($bill['due_date']),
                    'daysLeft' => $bill['days_left'],
                ] : null,
                'recent' => $this->cards->recent($account),
            ],
            'position' => $index === false ? 1 : $index + 1,
            'count' => $cards->count(),
            'prevId' => $index ? $cards[$index - 1]->id : null,
            'nextId' => $index !== false && $index + 1 < $cards->count() ? $cards[$index + 1]->id : null,
            'wallets' => Account::where('book_id', $account->book_id)->where('type', '!=', 'credit_card')->active()->ordered()->get()
                ->map(fn (Account $a) => ['value' => $a->id, 'label' => $a->name, 'balance' => (string) $a->balance])->all(),
            'now' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function pay(PaymentRequest $request, Account $account, TransferService $transfers): RedirectResponse
    {
        abort_unless($account->isCreditCard(), 404);

        $transfers->toAccount($request->user(), [...$request->validated(), 'to_account_id' => $account->id]);

        return to_route('cards.show', $account->id)->with('success', 'কার্ডের বিল পরিশোধ হয়েছে।');
    }
}
