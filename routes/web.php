<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurposeController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UtilityController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Hostinger / shared-hosting helpers (no SSH).
| Set TOOLS_SECRET in .env, then open:
|   /tools/cache-clear/{TOOLS_SECRET}
|   /tools/optimize-clear/{TOOLS_SECRET}
|   /tools/storage-link/{TOOLS_SECRET}
|   /tools/migrate/{TOOLS_SECRET}
*/
Route::prefix('tools')->name('tools.')->group(function () {
    Route::get('/cache-clear/{token}', [ToolsController::class, 'cacheClear'])->name('cache-clear');
    Route::get('/optimize-clear/{token}', [ToolsController::class, 'optimizeClear'])->name('optimize-clear');
    Route::get('/storage-link/{token}', [ToolsController::class, 'storageLink'])->name('storage-link');
    Route::get('/migrate/{token}', [ToolsController::class, 'migrate'])->name('migrate');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::redirect('/dashboard', '/')->name('dashboard');

    Route::get('/offline/snapshot', [OfflineController::class, 'snapshot'])->name('offline.snapshot');
    Route::post('/offline/sync', [OfflineController::class, 'sync'])->name('offline.sync');

    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::get('/transactions/{transaction}/attachment', [TransactionController::class, 'attachment'])->name('transactions.attachment');

    Route::get('/statement', [StatementController::class, 'index'])->name('statement.index');
    Route::get('/statement/pdf', [StatementController::class, 'pdf'])->name('statement.pdf');

    Route::resource('contacts', ContactController::class)->except('show');

    Route::get('/family', [FamilyController::class, 'index'])->name('family.index');
    Route::get('/family/invite', [FamilyController::class, 'create'])->name('family.create');
    Route::post('/family', [FamilyController::class, 'store'])->name('family.store');
    Route::post('/family/{connection}/accept', [FamilyController::class, 'accept'])->name('family.accept');
    Route::post('/family/{connection}/decline', [FamilyController::class, 'decline'])->name('family.decline');
    Route::delete('/family/{connection}', [FamilyController::class, 'destroy'])->name('family.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('/notifications/settings', [NotificationController::class, 'updateSettings'])->name('notifications.settings');

    Route::resource('wallets', WalletController::class)->except('show')->parameters(['wallets' => 'account']);

    Route::get('/settings/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/settings/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/settings/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/settings/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/settings/purposes', [PurposeController::class, 'index'])->name('purposes.index');
    Route::post('/settings/purposes', [PurposeController::class, 'store'])->name('purposes.store');
    Route::put('/settings/purposes/{purpose}', [PurposeController::class, 'update'])->name('purposes.update');
    Route::delete('/settings/purposes/{purpose}', [PurposeController::class, 'destroy'])->name('purposes.destroy');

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

    Route::prefix('apps')->name('apps.')->group(function () {
        Route::get('/', [UtilityController::class, 'index'])->name('index');
        Route::get('/calculator', [UtilityController::class, 'calculator'])->name('calculator');
        Route::get('/age', [UtilityController::class, 'age'])->name('age');
        Route::get('/notes', [UtilityController::class, 'notes'])->name('notes');
        Route::get('/puzzles', [UtilityController::class, 'puzzles'])->name('puzzles');
        Route::get('/social', [UtilityController::class, 'social'])->name('social');
        Route::get('/share', [UtilityController::class, 'share'])->name('share');
    });

    Route::get('/security/logins', LoginHistoryController::class)->name('security.logins');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    if (app()->isLocal()) {
        Route::get('/ui-test', fn () => Inertia::render('UiTest'))->name('ui-test');
    }
});

require __DIR__.'/auth.php';
