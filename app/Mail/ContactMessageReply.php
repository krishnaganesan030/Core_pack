<?php

namespace App\Mail;

use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageReply extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string|array<string, mixed> $replyBody */
    public function __construct(
        public string $contactName,
        public string $replySubject,
        public string|array $replyBody,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $renderer = app(EmailTemplateRenderer::class);
        $plainReply = strip_tags($renderer->renderRichHtml($this->replyBody));

        $rendered = $renderer->render(
            'contact-reply',
            $this->replySubject,
            'Hello {{ customer_name }},\n\n{{ reply_body }}\n\nRegards, Accessories Support',
            ['customer_name' => $this->contactName, 'reply_subject' => $this->replySubject, 'reply_body' => $plainReply],
        );

        return new Envelope(subject: $rendered['subject']);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $renderer = app(EmailTemplateRenderer::class);
        $replyHtml = $renderer->renderRichHtml($this->replyBody);

        $rendered = $renderer->render(
            'contact-reply',
            $this->replySubject,
            'Hello {{ customer_name }},\n\n{{ reply_body }}\n\nRegards, Accessories Support',
            ['customer_name' => $this->contactName, 'reply_subject' => $this->replySubject, 'reply_body' => strip_tags($replyHtml)],
            ['reply_body' => $replyHtml],
        );

        return new Content(
            view: 'emails.custom-template',
            with: [
                'emailSubject' => $rendered['subject'],
                'htmlBody' => $rendered['html'],
            ],
        );
    }
}
