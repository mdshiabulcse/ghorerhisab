<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemSettingService;
use Inertia\Inertia;
use Inertia\Response;

class HelpController extends Controller
{
    public function __invoke(SystemSettingService $settings): Response
    {
        return Inertia::render('Admin/Help', [
            'help' => $settings->helpValues(),
            'guides' => [
                [
                    'title' => 'Separate login',
                    'body' => 'User app: /login · Super admin: /manage/login. Different guards — works on desktop and mobile; admin cannot use user menus.',
                ],
                [
                    'title' => 'Mail errors',
                    'body' => 'Check Mail page issues, send test mail, then read Logs if SMTP fails. log mailer writes to storage/logs.',
                ],
                [
                    'title' => 'Scheduler',
                    'body' => 'ghorerhisab:reminders runs daily 09:00 Asia/Dhaka. Server needs cron schedule:run every minute.',
                ],
                [
                    'title' => 'Default settings',
                    'body' => 'System categories/purposes/relations are seeded (user_id null) and locked for end users. Personal extras are user-wise.',
                ],
                [
                    'title' => 'Family invite',
                    'body' => 'Users add family by phone/email only. App account names stay locked.',
                ],
            ],
        ]);
    }
}
