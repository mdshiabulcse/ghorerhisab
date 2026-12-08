<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatementRequest;
use App\Models\Account;
use App\Models\Contact;
use App\Services\BookService;
use App\Services\StatementService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StatementController extends Controller
{
    public function __construct(
        private readonly StatementService $statements,
        private readonly BookService $books,
    ) {
    }

    public function index(StatementRequest $request): Response
    {
        $book = $this->books->current($request->user());
        [$from, $to] = $request->range();

        return Inertia::render('Statement/Index', [
            'period' => $request->period(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'filters' => $request->filters(),
            'wallets' => Account::where('book_id', $book->id)->ordered()->get(['id', 'name'])
                ->map(fn ($a) => ['value' => $a->id, 'label' => $a->name]),
            'contacts' => Contact::orderBy('name')->get(['id', 'name'])
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name]),
            ...$this->statements->forPeriod($book, $from, $to, $request->filters()),
        ]);
    }

    /** PDF is generated in the browser (jsPDF) so Bangla fonts stay intact. */
    public function pdf(): SymfonyResponse
    {
        return redirect()->route('statement.index');
    }
}
