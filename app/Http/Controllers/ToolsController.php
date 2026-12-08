<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Hostinger-friendly one-click ops URLs (no SSH).
 * Guarded by TOOLS_SECRET — never leave that empty in production.
 */
class ToolsController extends Controller
{
    public function cacheClear(Request $request, string $token): Response
    {
        return $this->run($token, 'cache:clear', function () {
            $this->ensureWritableDirs();
            Artisan::call('cache:clear');

            return Artisan::output();
        });
    }

    public function optimizeClear(Request $request, string $token): Response
    {
        return $this->run($token, 'optimize:clear', function () {
            $this->ensureWritableDirs();

            // Hostinger often fails on a bundled optimize:clear — clear step by step.
            $steps = [
                'event:clear',
                'view:clear',
                'cache:clear',
                'route:clear',
                'config:clear',
                'clear-compiled',
            ];

            $lines = [];
            foreach ($steps as $step) {
                try {
                    Artisan::call($step);
                    $lines[] = $step.': '.trim(Artisan::output() ?: 'OK');
                } catch (Throwable $e) {
                    $lines[] = $step.': FAIL — '.$e->getMessage();
                }
            }

            // Drop leftover compiled/config cache files if artisan missed them.
            foreach ([
                base_path('bootstrap/cache/config.php'),
                base_path('bootstrap/cache/routes-v7.php'),
                base_path('bootstrap/cache/routes.php'),
                base_path('bootstrap/cache/events.php'),
            ] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                    $lines[] = 'unlink: '.basename($file);
                }
            }

            return implode("\n", $lines);
        });
    }

    public function storageLink(Request $request, string $token): Response
    {
        return $this->run($token, 'storage:link', function () {
            $link = public_path('storage');
            $target = storage_path('app/public');

            File::ensureDirectoryExists($target);

            if (is_link($link) || is_file($link) || is_dir($link)) {
                if (is_link($link) || is_file($link)) {
                    File::delete($link);
                } elseif (is_dir($link) && ! is_link($link)) {
                    // Hostinger sometimes creates a real folder instead of a symlink.
                    File::deleteDirectory($link);
                }
            }

            try {
                Artisan::call('storage:link', ['--force' => true]);

                return trim(Artisan::output() ?: 'OK');
            } catch (Throwable $e) {
                // Symlinks are often disabled on shared hosting — fall back to junction/copy hint.
                if (@symlink($target, $link)) {
                    return "symlink created manually\n{$link} → {$target}";
                }

                throw new \RuntimeException(
                    'storage:link failed (symlink may be disabled on Hostinger): '.$e->getMessage(),
                    0,
                    $e,
                );
            }
        });
    }

    public function migrate(Request $request, string $token): Response
    {
        return $this->run($token, 'migrate', function () {
            Artisan::call('migrate', ['--force' => true]);

            return Artisan::output();
        });
    }

    /** @param  callable(): string  $callback */
    private function run(string $token, string $command, callable $callback): Response
    {
        $this->guard($token);

        try {
            $output = $callback();

            return $this->plain(trim($command)." OK\n".trim((string) $output)."\n");
        } catch (Throwable $e) {
            report($e);

            return $this->plain(
                trim($command)." FAIL\n".$e->getMessage()."\n".$e->getFile().':'.$e->getLine()."\n",
                500,
            );
        }
    }

    private function guard(string $token): void
    {
        $secret = (string) config('app.tools_secret');

        if ($secret === '' || ! hash_equals($secret, $token)) {
            abort(404);
        }
    }

    private function ensureWritableDirs(): void
    {
        foreach ([
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('framework/views'),
            storage_path('framework/sessions'),
            storage_path('logs'),
            storage_path('app/public'),
            base_path('bootstrap/cache'),
        ] as $dir) {
            File::ensureDirectoryExists($dir);
            if (! is_writable($dir)) {
                @chmod($dir, 0775);
            }
        }
    }

    private function plain(string $body, int $status = 200): Response
    {
        return response($body, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
