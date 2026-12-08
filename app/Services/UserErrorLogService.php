<?php

namespace App\Services;

use App\Models\UserErrorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class UserErrorLogService
{
    public const KEEP_DAYS = 15;

    public function capture(Throwable $e, ?Request $request = null): void
    {
        try {
            if (! Schema::hasTable('user_error_logs')) {
                return;
            }

            $request ??= request();
            $userId = Auth::guard('web')->id();

            UserErrorLog::query()->create([
                'user_id' => $userId,
                'level' => 'error',
                'exception' => class_basename($e),
                'message' => Str::limit($e->getMessage() ?: $e::class, 2000),
                'file' => Str::limit((string) $e->getFile(), 255, ''),
                'line' => $e->getLine(),
                'url' => $request ? Str::limit($request->fullUrl(), 500, '') : null,
                'method' => $request?->method(),
                'ip' => $request?->ip(),
                'context' => [
                    'guard' => $this->activeGuard(),
                ],
            ]);
        } catch (Throwable) {
            // Never break the app while logging errors.
        }
    }

    private function activeGuard(): ?string
    {
        try {
            if (Auth::guard('web')->check()) {
                return 'web';
            }
            if (config('auth.guards.admin') && Auth::guard('admin')->check()) {
                return 'admin';
            }
        } catch (Throwable) {
            //
        }

        return null;
    }

    /**
     * First open problems grouped quietly (no user PII in API).
     *
     * @return list<array{open_count: int, first_error: array}>
     */
    public function firstProblemsByUser(int $limit = 50): array
    {
        $open = UserErrorLog::query()
            ->whereNull('resolved_at')
            ->where('created_at', '>=', now()->subDays(self::KEEP_DAYS))
            ->orderBy('created_at')
            ->get();

        return $open
            ->groupBy(fn (UserErrorLog $row) => $row->user_id ?? 'guest')
            ->map(function ($rows) {
                /** @var UserErrorLog $first */
                $first = $rows->first();

                return [
                    'open_count' => $rows->count(),
                    'first_error' => $this->serialize($first),
                ];
            })
            ->sortByDesc('open_count')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, level: string, exception: ?string, message: string, url: ?string, created_at: string, resolved: bool}>
     */
    public function recent(?int $userId = null, int $limit = 100): array
    {
        return UserErrorLog::query()
            ->when($userId !== null, fn ($q) => $userId === 0
                ? $q->whereNull('user_id')
                : $q->where('user_id', $userId))
            ->where('created_at', '>=', now()->subDays(self::KEEP_DAYS))
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (UserErrorLog $row) => $this->serialize($row))
            ->all();
    }

    public function markResolved(UserErrorLog $log): void
    {
        $log->forceFill(['resolved_at' => now()])->save();
    }

    public function markUserResolved(?int $userId): int
    {
        return UserErrorLog::query()
            ->whereNull('resolved_at')
            ->when(
                $userId === null,
                fn ($q) => $q->whereNull('user_id'),
                fn ($q) => $q->where('user_id', $userId),
            )
            ->update(['resolved_at' => now()]);
    }

    /**
     * Last 15 days daily laravel log file status.
     *
     * @return list<array{date: string, file: string, exists: bool, size: int, mtime: ?string}>
     */
    public function dailyLogStatus(int $days = self::KEEP_DAYS): array
    {
        $rows = [];

        for ($i = 0; $i < $days; $i++) {
            $date = now()->subDays($i)->format('Y-m-d');
            $path = storage_path("logs/laravel-{$date}.log");
            $exists = File::exists($path);

            $rows[] = [
                'date' => $date,
                'file' => "laravel-{$date}.log",
                'exists' => $exists,
                'size' => $exists ? (int) File::size($path) : 0,
                'mtime' => $exists ? date('Y-m-d H:i:s', File::lastModified($path)) : null,
            ];
        }

        // Legacy single file
        $single = storage_path('logs/laravel.log');
        if (File::exists($single)) {
            array_unshift($rows, [
                'date' => 'legacy',
                'file' => 'laravel.log',
                'exists' => true,
                'size' => (int) File::size($single),
                'mtime' => date('Y-m-d H:i:s', File::lastModified($single)),
            ]);
        }

        return $rows;
    }

    /** Delete daily log files older than KEEP_DAYS and old user_error_logs. */
    public function pruneOlderThan(int $days = self::KEEP_DAYS): array
    {
        $cutoff = now()->subDays($days)->startOfDay();
        $deletedFiles = [];

        foreach (File::glob(storage_path('logs/laravel-*.log')) as $path) {
            if (! preg_match('/laravel-(\d{4}-\d{2}-\d{2})\.log$/', basename($path), $m)) {
                continue;
            }

            if ($m[1] < $cutoff->format('Y-m-d')) {
                File::delete($path);
                $deletedFiles[] = basename($path);
            }
        }

        $deletedRows = 0;
        if (Schema::hasTable('user_error_logs')) {
            $deletedRows = UserErrorLog::query()->where('created_at', '<', $cutoff)->delete();
        }

        return [
            'deleted_files' => $deletedFiles,
            'deleted_rows' => $deletedRows,
            'keep_days' => $days,
        ];
    }

    /** @return array<string, mixed> */
    private function serialize(UserErrorLog $row): array
    {
        return [
            'id' => $row->id,
            'level' => $row->level,
            'exception' => $row->exception,
            'message' => $row->message,
            'file' => $row->file,
            'line' => $row->line,
            'url' => $row->url,
            'method' => $row->method,
            'created_at' => optional($row->created_at)?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'resolved' => $row->isResolved(),
        ];
    }
}
