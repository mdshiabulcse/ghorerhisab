<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::redirect('/dashboard', '/')->name('dashboard');

    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::get('/transactions/{transaction}/attachment', [TransactionController::class, 'attachment'])->name('transactions.attachment');

    Route::get('/statement', [StatementController::class, 'index'])->name('statement.index');
    Route::get('/statement/pdf', [StatementController::class, 'pdf'])->name('statement.pdf');

    Route::resource('contacts', ContactController::class)->except('show');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('/notifications/settings', [NotificationController::class, 'updateSettings'])->name('notifications.settings');

    Route::resource('wallets', WalletController::class)->except('show')->parameters(['wallets' => 'account']);

    Route::resource('loans', LoanController::class)->except('show');
    Route::post('/loans/{loan}/pay', [LoanController::class, 'pay'])->name('loans.pay');

    Route::get('/cards', [CardController::class, 'index'])->name('cards.index');
    Route::get('/cards/{account}', [CardController::class, 'show'])->name('cards.show');
    Route::post('/cards/{account}/pay', [CardController::class, 'pay'])->name('cards.pay');

    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::post('/books', [BookController::class, 'store'])->name('books.store');
    Route::patch('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::post('/books/{book}/switch', [BookController::class, 'switch'])->name('books.switch');

    Route::get('/more', fn () => Inertia::render('More/Index'))->name('more');
    Route::get('/security/logins', LoginHistoryController::class)->name('security.logins');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    if (app()->isLocal()) {
        Route::get('/ui-test', fn () => Inertia::render('UiTest'))->name('ui-test');
    }
});

require __DIR__.'/auth.php';
