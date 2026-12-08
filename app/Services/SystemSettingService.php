<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SystemSettingService
{
    private const CACHE_KEY = 'system_settings_map';

    /** @return array<string, ?string> */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            return SystemSetting::query()->pluck('value', 'key')->all();
        });
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, ?string $value, string $group = 'general'): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /** @param  array<string, mixed>  $pairs */
    public function putMany(array $pairs, string $group = 'general'): void
    {
        foreach ($pairs as $key => $value) {
            if ($value === null) {
                continue;
            }

            $this->set($key, is_string($value) ? $value : (string) $value, $group);
        }
    }

    public function applyMailConfig(): void
    {
        $map = $this->all();

        if ($mailer = $map['mail.mailer'] ?? null) {
            config(['mail.default' => $mailer]);
        }

        if ($host = $map['mail.host'] ?? null) {
            config(['mail.mailers.smtp.host' => $host]);
        }

        if ($port = $map['mail.port'] ?? null) {
            config(['mail.mailers.smtp.port' => (int) $port]);
        }

        if (array_key_exists('mail.username', $map) && $map['mail.username'] !== null) {
            config(['mail.mailers.smtp.username' => $map['mail.username']]);
        }

        if (! empty($map['mail.password_enc'])) {
            try {
                config(['mail.mailers.smtp.password' => Crypt::decryptString($map['mail.password_enc'])]);
            } catch (\Throwable) {
                // keep env password
            }
        }

        if ($scheme = $map['mail.scheme'] ?? null) {
            config(['mail.mailers.smtp.scheme' => $scheme === '' ? null : $scheme]);
        }

        if ($from = $map['mail.from.address'] ?? null) {
            config(['mail.from.address' => $from]);
        }

        if ($name = $map['mail.from.name'] ?? null) {
            config(['mail.from.name' => $name]);
        }
    }

    /** @return array<string, mixed> */
    public function mailFormValues(): array
    {
        $map = $this->all();

        return [
            'mailer' => $map['mail.mailer'] ?? config('mail.default'),
            'host' => $map['mail.host'] ?? config('mail.mailers.smtp.host'),
            'port' => (string) ($map['mail.port'] ?? config('mail.mailers.smtp.port')),
            'username' => $map['mail.username'] ?? config('mail.mailers.smtp.username'),
            'password_set' => ! empty($map['mail.password_enc']) || filled(config('mail.mailers.smtp.password')),
            'scheme' => $map['mail.scheme'] ?? config('mail.mailers.smtp.scheme'),
            'from_address' => $map['mail.from.address'] ?? config('mail.from.address'),
            'from_name' => $map['mail.from.name'] ?? config('mail.from.name'),
        ];
    }

    /** @return array<string, ?string> */
    public function helpValues(): array
    {
        $map = $this->all();

        return [
            'support_email' => $map['help.support_email'] ?? config('mail.from.address'),
            'support_phone' => $map['help.support_phone'] ?? null,
            'notes' => $map['help.notes'] ?? null,
        ];
    }

    public function setMailPassword(?string $plain): void
    {
        if ($plain === null || $plain === '') {
            return;
        }

        $this->set('mail.password_enc', Crypt::encryptString($plain), 'mail');
    }
}
