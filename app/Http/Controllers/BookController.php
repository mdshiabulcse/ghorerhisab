<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Services\BookService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books)
    {
    }

    public function index(Request $request): Response
    {
        $current = $this->books->current($request->user());

        return Inertia::render('Books/Index', [
            'books' => Book::withSum(['accounts' => fn ($q) => $q->where('type', '!=', 'credit_card')], 'balance')
                ->orderBy('id')->get()
                ->map(fn (Book $b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'balance' => Money::normalize((string) ($b->accounts_sum_balance ?? '0')),
                    'current' => $b->id === $current->id,
                ]),
        ]);
    }

    public function store(BookRequest $request): RedirectResponse
    {
        $this->books->create($request->user(), $request->validated());

        return to_route('home')->with('success', 'নতুন খাতা খোলা হয়েছে।');
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $this->books->rename($book, $request->validated('name'));

        return back()->with('success', 'খাতার নাম বদলানো হয়েছে।');
    }

    public function switch(Request $request, Book $book): RedirectResponse
    {
        Gate::authorize('view', $book);

        $this->books->switchTo($request->user(), $book);

        return to_route('home')->with('success', $book->name.' খোলা হয়েছে।');
    }
}
