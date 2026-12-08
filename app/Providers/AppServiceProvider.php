<?php

namespace App\Providers;

use App\Events\CardLimitReached;
use App\Events\LargeTransactionCreated;
use App\Events\TransferCompleted;
use App\Listeners\SendTransactionAlerts;
use App\Listeners\SendWelcomeEmail;
use App\Services\SystemSettingService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Hostinger often serves a stale config.php cache — ensure admin guard always exists.
        $this->ensureAdminAuthGuard();

        Event::listen(Registered::class, SendWelcomeEmail::class);
        Event::listen(TransferCompleted::class, [SendTransactionAlerts::class, 'handleTransfer']);
        Event::listen(LargeTransactionCreated::class, [SendTransactionAlerts::class, 'handleLarge']);
        Event::listen(CardLimitReached::class, [SendTransactionAlerts::class, 'handleCardLimit']);

        try {
            if (Schema::hasTable('system_settings')) {
                app(SystemSettingService::class)->applyMailConfig();
            }
        } catch (\Throwable) {
            // DB may be unavailable during early install / migrate
        }
    }

    private function ensureAdminAuthGuard(): void
    {
        if (! config('auth.guards.admin')) {
            config([
                'auth.guards.admin' => [
                    'driver' => 'session',
                    'provider' => 'admins',
                ],
            ]);
        }

        if (! config('auth.providers.admins')) {
            config([
                'auth.providers.admins' => [
                    'driver' => 'eloquent',
                    'model' => \App\Models\Admin::class,
                ],
            ]);
        }
    }
}
