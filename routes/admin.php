<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HelpController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MailController;
use App\Http\Controllers\Admin\SchedulerController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

// Separate ops panel — not the user app. Login: /manage/login
Route::prefix('manage')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/mail', [MailController::class, 'edit'])->name('mail.edit');
        Route::put('/mail', [MailController::class, 'update'])->name('mail.update');
        Route::post('/mail/test', [MailController::class, 'test'])->name('mail.test');

        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
        Route::post('/logs/{userErrorLog}/resolve', [LogController::class, 'resolve'])->name('logs.resolve');
        Route::post('/logs/prune', [LogController::class, 'prune'])->name('logs.prune');

        Route::get('/scheduler', [SchedulerController::class, 'index'])->name('scheduler.index');
        Route::post('/scheduler/reminders', [SchedulerController::class, 'runReminders'])->name('scheduler.reminders');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/help', [SettingsController::class, 'updateHelp'])->name('settings.help');

        Route::get('/help', HelpController::class)->name('help');
    });
});

// Old URL → new manage panel
Route::any('/super-admin/{path?}', function (?string $path = null) {
    $target = '/manage'.($path !== null && $path !== '' ? '/'.$path : '');
    $query = request()->getQueryString();

    return redirect($target.($query ? '?'.$query : ''), 301);
})->where('path', '.*');
