<?php

namespace App\Services;

use App\Enums\LoginStatus;
use App\Models\LoginHistory;
use App\Models\User;
use App\Notifications\NewDeviceLoginAlert;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class LoginHistoryService
{
    public function recordSuccess(User $user, Request $request): LoginHistory
    {
        $history = $this->record($user, LoginStatus::Success, $request);

        if ($this->isNewDevice($user, $history)) {
            $user->notify(new NewDeviceLoginAlert($history));
        }

        return $history;
    }

    public function recordFailure(?User $user, Request $request): LoginHistory
    {
        return $this->record($user, LoginStatus::Failed, $request);
    }

    public function recordLogout(User $user, Request $request): void
    {
        LoginHistory::ownedBy($user)
            ->where('status', LoginStatus::Success->value)
            ->where('ip', $request->ip())
            ->whereNull('logout_at')
            ->latest('login_at')
            ->first()
            ?->update(['logout_at' => now()]);
    }

    /** A browser + OS + IP combination this user has never logged in from before (first login excluded). */
    public function isNewDevice(User $user, LoginHistory $current): bool
    {
        $previous = LoginHistory::ownedBy($user)
            ->where('status', LoginStatus::Success->value)
            ->whereKeyNot($current->id);

        if (! $previous->exists()) {
            return false;
        }

        return ! (clone $previous)
            ->where('browser', $current->browser)
            ->where('os', $current->os)
            ->where('ip', $current->ip)
            ->exists();
    }

    private function record(?User $user, LoginStatus $status, Request $request): LoginHistory
    {
        $agent = new Agent;
        $agent->setUserAgent((string) $request->userAgent());

        $browser = $agent->browser() ?: null;
        $os = $agent->platform() ?: null;

        return LoginHistory::create([
            'user_id' => $user?->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'browser' => $browser,
            'os' => $os,
            'device_type' => match (true) {
                $agent->isTablet() => 'tablet',
                $agent->isMobile() => 'mobile',
                $agent->isRobot() => 'robot',
                default => 'desktop',
            },
            'status' => $status,
            'login_at' => now(),
        ]);
    }
}
