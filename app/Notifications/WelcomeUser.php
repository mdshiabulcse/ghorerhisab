<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ঘরের হিসাব · স্বাগতম')
            ->greeting('আসসালামু আলাইকুম, '.$notifiable->name)
            ->line('আপনার ঘরের হিসাব অ্যাকাউন্ট তৈরি হয়েছে।')
            ->line('লগইন ইমেইল: '.$notifiable->email)
            ->action('অ্যাপে যান', url('/'))
            ->line('পাসওয়ার্ড ভুলে গেলে লগইন পেজ থেকে রিসেট লিংক নিতে পারবেন।')
            ->salutation('শুভকামনা, ঘরের হিসাব');
    }
}
