<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserErrorLog;
use App\Services\UserErrorLogService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LogController extends Controller
{
    public function __construct(private readonly UserErrorLogService $errors)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Admin/Logs', [
            'keepDays' => UserErrorLogService::KEEP_DAYS,
            'firstProblems' => $this->errors->firstProblemsByUser(),
            'recent' => $this->errors->recent(),
            'dailyStatus' => $this->errors->dailyLogStatus(),
        ]);
    }

    public function resolve(UserErrorLog $userErrorLog): RedirectResponse
    {
        $this->errors->markResolved($userErrorLog);

        return back()->with('success', 'Error marked resolved.');
    }

    public function prune(): RedirectResponse
    {
        $result = $this->errors->pruneOlderThan();

        return back()->with(
            'success',
            'Pruned '.count($result['deleted_files']).' file(s) and '.$result['deleted_rows'].' DB row(s) older than '.$result['keep_days'].' days.'
        );
    }
}
