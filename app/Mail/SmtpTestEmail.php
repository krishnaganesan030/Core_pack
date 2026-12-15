<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SmtpTestEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientEmail,
        public ?string $smtpHost = null,
        public ?string $fromEmail = null,
        public ?string $fromSenderName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Accessories SMTP configuration test',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.smtp-test',
            text: 'emails.smtp-test-text',
            with: [
                'recipientEmail' => $this->recipientEmail,
                'sentAt' => now()->format('d M Y, h:i A T'),
                'environment' => app()->environment(),
                'fromAddress' => $this->fromEmail ?: (config('mail.from.address') ?: 'hello@example.com'),
                'fromName' => $this->fromSenderName ?: (config('mail.from.name') ?: 'Accessories'),
                'host' => $this->smtpHost ?: (config('mail.mailers.smtp.host') ?: 'smtp.mailtrap.io'),
            ],
        );
    }
}
