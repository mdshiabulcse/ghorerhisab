<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordBn extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ঘরের হিসাব · পাসওয়ার্ড রিসেট')
            ->greeting('আসসালামু আলাইকুম')
            ->line('আপনার অ্যাকাউন্টের পাসওয়ার্ড রিসেট করার অনুরোধ এসেছে।')
            ->action('নতুন পাসওয়ার্ড দিন', $this->resetUrl($notifiable))
            ->line('এই লিংকটি সীমিত সময়ের জন্য কাজ করবে। আপনি অনুরোধ না করে থাকলে এই মেইল উপেক্ষা করুন।')
            ->salutation('ধন্যবাদ, ঘরের হিসাব');
    }
}
