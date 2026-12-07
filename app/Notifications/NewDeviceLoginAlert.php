<?php

namespace App\Notifications;

use App\Models\LoginHistory;
use App\Support\Bn;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Always sent in-app and by e-mail; users cannot switch it off. */
class NewDeviceLoginAlert extends Notification
{
    use Queueable;

    public function __construct(public LoginHistory $history)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('নতুন ডিভাইস থেকে লগইন — ঘরের হিসাব')
            ->greeting('আসসালামু আলাইকুম, '.$notifiable->name)
            ->line('আপনার অ্যাকাউন্টে নতুন ডিভাইস থেকে লগইন হয়েছে।')
            ->line($this->device().' · IP '.$this->history->ip)
            ->line('সময়: '.Bn::dateTime($this->history->login_at))
            ->line('আপনি না হলে এখনই পাসওয়ার্ড বদলান।')
            ->action('পাসওয়ার্ড বদলান', route('profile.edit'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'security',
            'title' => 'নতুন ডিভাইস থেকে লগইন',
            'body' => $this->device().' · IP '.$this->history->ip.'। আপনি না হলে পাসওয়ার্ড বদলান।',
            'transaction_id' => null,
            'emailed' => true,
        ];
    }

    private function device(): string
    {
        return collect([$this->history->browser, $this->history->os])->filter()->implode(' · ') ?: 'অজানা ডিভাইস';
    }
}
