<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\LoginHistoryService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;

class RecordLoginActivity
{
    public function __construct(
        private readonly LoginHistoryService $history,
        private readonly Request $request,
    ) {
    }

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->history->recordSuccess($event->user, $this->request);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $this->history->recordFailure($event->user instanceof User ? $event->user : null, $this->request);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->history->recordLogout($event->user, $this->request);
        }
    }
}
