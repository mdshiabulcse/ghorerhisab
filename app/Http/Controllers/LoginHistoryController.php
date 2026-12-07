<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use Inertia\Inertia;
use Inertia\Response;

class LoginHistoryController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Security/Logins', [
            'logins' => LoginHistory::latest('login_at')->limit(30)->get()->map(fn (LoginHistory $h) => [
                'id' => $h->id,
                'browser' => $h->browser,
                'os' => $h->os,
                'device_type' => $h->device_type,
                'ip' => $h->ip,
                'status' => $h->status->value,
                'login_at' => $h->login_at->toIso8601String(),
                'logout_at' => $h->logout_at?->toIso8601String(),
            ]),
        ]);
    }
}
