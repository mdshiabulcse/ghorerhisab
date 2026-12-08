<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Purpose;
use App\Models\RelationType;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Mail\AdminTestMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminOpsService
{
    public function __construct(private readonly SystemSettingService $settings)
    {
    }

    /** @return array<string, mixed> */
    public function dashboard(): array
    {
        $log = $this->errorLogSummary(5);
        $tasks = $this->scheduledTasks();

        return [
            'users' => User::query()->count(),
            'admins_note' => 'Login URL: /manage/login · Dashboard: /manage',
            'mail' => $this->mailStatus(),
            'scheduler' => [
                'tasks' => count($tasks),
                'timezone' => config('app.timezone'),
                'upcoming' => array_slice($tasks, 0, 5),
            ],
            'errors' => [
                'recent' => $log['error_count'],
                'log_file' => $log['file'],
                'writable' => $log['writable'],
                'preview' => array_slice($log['lines'], 0, 5),
            ],
            'defaults' => $this->defaultCounts(),
            'queue' => config('queue.default'),
            'app_env' => config('app.env'),
            'app_debug' => (bool) config('app.debug'),
            'app_url' => config('app.url'),
            'now' => now()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
        ];
    }

    /** @return array<string, mixed> */
    public function mailStatus(): array
    {
        $this->settings->applyMailConfig();
        $form = $this->settings->mailFormValues();

        $issues = [];
        if (($form['mailer'] ?? '') === 'smtp') {
            if (! filled($form['host'])) {
                $issues[] = 'SMTP host missing';
            }
            if (! filled($form['from_address'])) {
                $issues[] = 'From address missing';
            }
        }

        if (($form['mailer'] ?? '') === 'log') {
            $issues[] = 'Mailer is "log" — emails write to log file, not real inbox';
        }

        return [
            ...$form,
            'ok' => $issues === [],
            'issues' => $issues,
            'source' => 'env + system_settings overrides',
        ];
    }

    public function sendTestMail(string $to): void
    {
        $this->settings->applyMailConfig();

        Mail::to($to)->send(new AdminTestMail((string) config('mail.default')));
    }

    /** @return array{file: string, writable: bool, error_count: int, lines: list<array{level: string, time: ?string, message: string}>} */
    public function errorLogSummary(int $limit = 80): array
    {
        $path = storage_path('logs/laravel.log');
        $exists = File::exists($path);

        if (! $exists) {
            return [
                'file' => $path,
                'writable' => is_writable(dirname($path)),
                'error_count' => 0,
                'lines' => [],
                'size' => 0,
            ];
        }

        $raw = $this->tailFile($path, 400);
        $entries = $this->parseLogEntries($raw);
        $errors = array_values(array_filter(
            $entries,
            fn (array $e) => in_array($e['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)
        ));

        return [
            'file' => $path,
            'writable' => is_writable($path),
            'error_count' => count($errors),
            'lines' => array_slice(array_reverse($errors ?: $entries), 0, $limit),
            'size' => File::size($path),
        ];
    }

    public function clearErrorLog(): void
    {
        $path = storage_path('logs/laravel.log');
        if (File::exists($path)) {
            File::put($path, '');
        }
    }

    /** @return list<array{command: string, expression: string, description: string, next: ?string, timezone: string}> */
    public function scheduledTasks(): array
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);

        return collect($schedule->events())
            ->map(function (Event $event) {
                $command = $event->command ?? $event->description ?? 'closure';
                $command = Str::of((string) $command)->replace("'", '')->after('artisan')->trim()->toString() ?: (string) $command;

                return [
                    'command' => $command,
                    'expression' => $event->expression,
                    'description' => (string) ($event->description ?: $command),
                    'next' => method_exists($event, 'nextRunDate')
                        ? optional($event->nextRunDate())?->timezone(config('app.timezone'))->format('Y-m-d H:i:s')
                        : null,
                    'timezone' => (string) ($event->timezone ?: config('app.timezone')),
                ];
            })
            ->values()
            ->all();
    }

    public function runReminders(): string
    {
        Artisan::call('ghorerhisab:reminders');

        return trim(Artisan::output()) ?: 'Reminders command finished.';
    }

    /** @return array<string, int|string|null> */
    public function defaultCounts(): array
    {
        return [
            'system_categories' => Category::withoutGlobalScopes()->whereNull('user_id')->count(),
            'system_purposes' => Purpose::withoutGlobalScopes()->whereNull('user_id')->count(),
            'system_relations' => RelationType::withoutGlobalScopes()->whereNull('user_id')->count(),
            'failed_jobs' => $this->tableCount('failed_jobs'),
            'jobs' => $this->tableCount('jobs'),
        ];
    }

    private function tableCount(string $table): int
    {
        try {
            return DB::table($table)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function tailFile(string $path, int $maxLines): string
    {
        $size = File::size($path);
        $read = min($size, 256_000);
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            return '';
        }

        fseek($fh, -$read, SEEK_END);
        $data = stream_get_contents($fh) ?: '';
        fclose($fh);

        $lines = preg_split("/\r\n|\n|\r/", $data) ?: [];

        return implode("\n", array_slice($lines, -$maxLines));
    }

    /**
     * @return list<array{level: string, time: ?string, message: string}>
     */
    private function parseLogEntries(string $raw): array
    {
        $entries = [];
        $chunks = preg_split('/(?=^\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}[^\]]*\]\s+)/m', $raw) ?: [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (! preg_match('/^\[(?P<time>[^\]]+)\]\s+(?P<env>\w+)\.(?P<level>\w+):\s*(?P<body>.*)$/s', $chunk, $m)) {
                continue;
            }

            $body = trim(Str::limit(preg_replace('/\s+/', ' ', $m['body']) ?? $m['body'], 400));

            $entries[] = [
                'level' => strtoupper($m['level']),
                'time' => $m['time'],
                'message' => $body,
            ];
        }

        return $entries;
    }
}
