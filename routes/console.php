<?php

use App\Services\ReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ghorerhisab:reminders', function (ReminderService $reminders) {
    $this->info('Reminders sent: '.$reminders->sendAll());
})->purpose('Send loan / DPS installment and credit card bill reminders');

Schedule::command('ghorerhisab:reminders')->dailyAt('09:00')->timezone('Asia/Dhaka');
Schedule::command('ghorerhisab:prune-logs --days=15')->dailyAt('01:15')->timezone('Asia/Dhaka');
