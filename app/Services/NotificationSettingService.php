<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class NotificationSettingService
{
    /** Rows shown on the notifications screen, in design order. */
    public const VISIBLE = [NotificationEvent::Transfer, NotificationEvent::Due, NotificationEvent::Login];

    public function __construct(private readonly UserSetupService $setup)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forScreen(User $user): array
    {
        $settings = $this->all($user);

        return array_map(fn (NotificationEvent $event) => [
            'key' => $event->value,
            'label' => $event->label(),
            'in_app' => $event->isLocked() || $settings[$event->value]->in_app,
            'email' => $event->isLocked() || $settings[$event->value]->email,
            'locked' => $event->isLocked(),
        ], self::VISIBLE);
    }

    /** @return list<string> Laravel notification channels for this event. */
    public function channelsFor(User $user, NotificationEvent $event): array
    {
        if ($event->isLocked()) {
            return ['database', 'mail'];
        }

        $setting = $this->all($user)[$event->value];

        return array_values(array_filter([
            $setting->in_app ? 'database' : null,
            $setting->email ? 'mail' : null,
        ]));
    }

    public function update(User $user, NotificationEvent $event, string $channel, bool $enabled): void
    {
        if ($event->isLocked()) {
            throw ValidationException::withMessages(['key' => 'লগইন সতর্কতা সবসময় চালু থাকে।']);
        }

        $setting = $this->all($user)[$event->value];
        $setting->update([$channel => $enabled]);
    }

    /** @return array<string, NotificationSetting> */
    private function all(User $user): array
    {
        $this->setup->ensureNotificationSettings($user);

        return NotificationSetting::ownedBy($user)->get()->keyBy(fn ($s) => $s->event_key->value)->all();
    }
}
