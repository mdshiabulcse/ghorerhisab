<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationSettingRequest;
use App\Services\NotificationSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationSettingService $settings)
    {
    }

    public function index(Request $request): Response
    {
        $notifications = $request->user()->notifications()->limit(50)->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? 'info',
                'title' => $n->data['title'] ?? '',
                'body' => $n->data['body'] ?? '',
                'emailed' => (bool) ($n->data['emailed'] ?? false),
                'url' => $n->data['url'] ?? (isset($n->data['transaction_id']) ? route('transactions.edit', $n->data['transaction_id']) : null),
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at->toIso8601String(),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'settings' => $this->settings->forScreen($request->user()),
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'সব নোটিফিকেশন পড়া হয়েছে।');
    }

    public function updateSettings(NotificationSettingRequest $request): RedirectResponse
    {
        $this->settings->update($request->user(), $request->event(), $request->validated('channel'), $request->boolean('enabled'));

        return back()->with('success', 'নোটিফিকেশন সেটিংস আপডেট হয়েছে।');
    }
}
