<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminMailSettingsRequest;
use App\Http\Requests\Admin\AdminTestMailRequest;
use App\Services\AdminOpsService;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MailController extends Controller
{
    public function __construct(
        private readonly AdminOpsService $ops,
        private readonly SystemSettingService $settings,
    ) {
    }

    public function edit(): Response
    {
        return Inertia::render('Admin/Mail', [
            'mail' => $this->ops->mailStatus(),
        ]);
    }

    public function update(AdminMailSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->settings->putMany([
            'mail.mailer' => $data['mailer'],
            'mail.host' => $data['host'] ?? null,
            'mail.port' => $data['port'] ?? null,
            'mail.username' => $data['username'] ?? '',
            'mail.scheme' => $data['scheme'] ?? '',
            'mail.from.address' => $data['from_address'],
            'mail.from.name' => $data['from_name'],
        ], 'mail');

        $this->settings->setMailPassword($data['password'] ?? null);
        $this->settings->applyMailConfig();

        return back()->with('success', 'মেইল সেটিংস সেভ হয়েছে।');
    }

    public function test(AdminTestMailRequest $request): RedirectResponse
    {
        try {
            $this->ops->sendTestMail($request->validated('to'));
        } catch (\Throwable $e) {
            return back()->with('error', 'টেস্ট মেইল ব্যর্থ: '.$e->getMessage());
        }

        return back()->with('success', 'টেস্ট মেইল পাঠানো হয়েছে (মেইলার: '.config('mail.default').')।');
    }
}
