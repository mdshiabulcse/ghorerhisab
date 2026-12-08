<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOpsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SchedulerController extends Controller
{
    public function index(AdminOpsService $ops): Response
    {
        return Inertia::render('Admin/Scheduler', [
            'tasks' => $ops->scheduledTasks(),
            'timezone' => config('app.timezone'),
            'hint' => 'Production-এ cron: * * * * * php artisan schedule:run',
        ]);
    }

    public function runReminders(AdminOpsService $ops): RedirectResponse
    {
        $output = $ops->runReminders();

        return back()->with('success', $output);
    }
}
