<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransactionAlert extends Notification
{
    use Queueable;

    /**
     * @param  string  $kind  transfer | in | out | due — picks the icon tile colour on screen
     * @param  list<string>  $channels
     */
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?int $transactionId,
        public array $channels,
        public ?string $url = null,
        // Reminders carry a key so the same reminder is not sent twice.
        public ?string $key = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title.' — ঘরের হিসাব')
            ->greeting('আসসালামু আলাইকুম, '.$notifiable->name)
            ->line($this->title)
            ->line($this->body);

        $url = $this->url ?? ($this->transactionId ? route('transactions.edit', $this->transactionId) : null);

        return $url ? $mail->action('বিস্তারিত দেখুন', $url) : $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'transaction_id' => $this->transactionId,
            'url' => $this->url,
            'key' => $this->key,
            'emailed' => in_array('mail', $this->channels, true),
        ];
    }
}
