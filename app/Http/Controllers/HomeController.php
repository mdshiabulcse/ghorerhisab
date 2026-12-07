<?php

namespace App\Http\Controllers;

use App\Services\BookService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, BookService $books, DashboardService $dashboard): Response
    {
        $book = $books->current($request->user());

        return Inertia::render('Home', [
            'user' => ['name' => $request->user()->name],
            'book' => ['id' => $book->id, 'name' => $book->name],
            ...$dashboard->forBook($book),
        ]);
    }
}
