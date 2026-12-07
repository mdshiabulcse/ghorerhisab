<?php

namespace App\Http\Controllers;

use App\Enums\LoanKind;
use App\Http\Requests\LoanRequest;
use App\Http\Requests\PaymentRequest;
use App\Models\Account;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Loan;
use App\Services\BookService;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanService $loans,
        private readonly BookService $books,
    ) {
    }

    public function index(Request $request): Response
    {
        $book = $this->books->current($request->user());
        $tab = LoanKind::tryFrom((string) $request->query('tab'))?->value ?? LoanKind::Taken->value;

        return Inertia::render('Loans/Index', [
            'tab' => $tab,
            'now' => now()->format('Y-m-d\TH:i'),
            'wallets' => $this->wallets($book),
            'hasCards' => Account::where('book_id', $book->id)->where('type', 'credit_card')->active()->exists(),
            ...$this->loans->forBook($book),
        ]);
    }

    public function create(Request $request): Response
    {
        $book = $this->books->current($request->user());
        $kind = LoanKind::tryFrom((string) $request->query('kind'))?->value ?? LoanKind::Taken->value;

        return Inertia::render('Loans/Form', [
            'loan' => null,
            'kind' => $kind,
            'kinds' => LoanKind::options(),
            'contacts' => $this->contacts(),
            'wallets' => $this->wallets($book),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(LoanRequest $request): RedirectResponse
    {
        $loan = $this->loans->create($request->user(), $this->books->current($request->user()), $request->validated());

        return to_route('loans.index', ['tab' => $loan->kind->value])->with('success', 'নতুন হিসাব যোগ হয়েছে।');
    }

    public function edit(Request $request, Loan $loan): Response
    {
        Gate::authorize('update', $loan);

        return Inertia::render('Loans/Form', [
            'loan' => [
                ...$loan->only(['id', 'title', 'institution', 'contact_id', 'installments_total', 'opening_paid_count', 'note']),
                'kind' => $loan->kind->value,
                'principal' => (string) $loan->principal,
                'interest_rate' => $loan->interest_rate !== null ? (string) $loan->interest_rate : null,
                'installment_amount' => $loan->installment_amount !== null ? (string) $loan->installment_amount : null,
                'opening_paid_amount' => (string) $loan->opening_paid_amount,
                'start_date' => $loan->start_date->toDateString(),
                'due_date' => $loan->due_date?->toDateString(),
                'closed' => $loan->closed_at !== null,
            ],
            'kind' => $loan->kind->value,
            'kinds' => LoanKind::options(),
            'contacts' => $this->contacts(),
            'wallets' => [],
            'today' => now()->toDateString(),
        ]);
    }

    public function update(LoanRequest $request, Loan $loan): RedirectResponse
    {
        $this->loans->update($loan, $request->validated());

        return to_route('loans.index', ['tab' => $loan->kind->value])->with('success', 'হিসাব আপডেট হয়েছে।');
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        Gate::authorize('delete', $loan);

        $this->loans->delete($loan);

        return to_route('loans.index', ['tab' => $loan->kind->value])->with('success', 'মুছে ফেলা হয়েছে।');
    }

    public function pay(PaymentRequest $request, Loan $loan): RedirectResponse
    {
        $this->loans->pay($request->user(), $loan, $request->validated());

        return to_route('loans.index', ['tab' => $loan->kind->value])->with('success', 'সেভ হয়েছে।');
    }

    private function wallets(Book $book): array
    {
        return Account::where('book_id', $book->id)->where('type', '!=', 'credit_card')->active()->ordered()->get()
            ->map(fn (Account $a) => ['value' => $a->id, 'label' => $a->name, 'balance' => (string) $a->balance])->all();
    }

    private function contacts(): array
    {
        return Contact::orderBy('name')->get(['id', 'name'])->map(fn (Contact $c) => ['value' => $c->id, 'label' => $c->name])->all();
    }
}
