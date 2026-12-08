<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $mailerName)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ঘরের হিসাব · test mail');
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.admin-test',
            with: [
                'mailerName' => $this->mailerName,
                'sentAt' => now()->toDateTimeString(),
            ],
        );
    }
}
