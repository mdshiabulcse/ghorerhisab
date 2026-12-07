<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatementRequest;
use App\Models\Account;
use App\Models\Contact;
use App\Services\BookService;
use App\Services\StatementService;
use App\Support\Bn;
use Barryvdh\DomPDF\Facade\Pdf;
use Inertia\Inertia;
use Inertia\Response;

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

    public function pdf(StatementRequest $request)
    {
        $book = $this->books->current($request->user());
        [$from, $to] = $request->range();
        $filters = $request->filters();

        $statement = $this->statements->forPeriod($book, $from, $to, $filters);

        $pdf = Pdf::loadView('pdf.statement', [
            'user' => $request->user(),
            'book' => $book,
            'range' => Bn::range($from, $to),
            'wallet' => $filters['account_id'] ? Account::find($filters['account_id'])?->name : null,
            'contact' => $filters['contact_id'] ? Contact::find($filters['contact_id'])?->name : null,
            'generatedAt' => Bn::dateTime(now()),
            ...$statement,
        ])->setPaper('a4');

        return $pdf->download('statement-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }
}
