<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOpsService;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(AdminOpsService $ops, SystemSettingService $settings): Response
    {
        return Inertia::render('Admin/Settings', [
            'defaults' => $ops->defaultCounts(),
            'help' => $settings->helpValues(),
            'app' => [
                'name' => config('app.name'),
                'url' => config('app.url'),
                'env' => config('app.env'),
                'debug' => (bool) config('app.debug'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
                'queue' => config('queue.default'),
                'cache' => config('cache.default'),
                'session' => config('session.driver'),
            ],
        ]);
    }

    public function updateHelp(Request $request, SystemSettingService $settings): RedirectResponse
    {
        $data = $request->validate([
            'support_email' => ['nullable', 'email', 'max:120'],
            'support_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $settings->putMany([
            'help.support_email' => $data['support_email'] ?? '',
            'help.support_phone' => $data['support_phone'] ?? '',
            'help.notes' => $data['notes'] ?? '',
        ], 'help');

        return back()->with('success', 'Help / support সেটিংস সেভ হয়েছে।');
    }
}
