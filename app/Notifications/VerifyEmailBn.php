<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailBn extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ঘরের হিসাব · ইমেইল যাচাই করুন')
            ->greeting('স্বাগতম!')
            ->line('রেজিস্ট্রেশন সম্পন্ন হয়েছে। অ্যাকাউন্ট চালু রাখতে ইমেইল যাচাই করুন।')
            ->action('ইমেইল যাচাই করুন', $this->verificationUrl($notifiable))
            ->line('আপনি রেজিস্টার না করে থাকলে এই মেইল উপেক্ষা করুন।')
            ->salutation('ধন্যবাদ, ঘরের হিসাব');
    }
}
