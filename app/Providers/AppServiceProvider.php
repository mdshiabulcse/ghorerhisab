<?php

namespace App\Providers;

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

        Event::listen(Registered::class, SendWelcomeEmail::class);

        try {
            if (Schema::hasTable('system_settings')) {
                app(SystemSettingService::class)->applyMailConfig();
            }
        } catch (\Throwable) {
            // DB may be unavailable during early install / migrate
        }
    }
}
