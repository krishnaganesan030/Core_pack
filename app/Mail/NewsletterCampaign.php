<?php

namespace App\Mail;

use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterCampaign extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string|array<string, mixed> $body */
    public function __construct(public string $campaignTitle, public string|array $body) {}

    public function envelope(): Envelope
    {
        $renderer = app(EmailTemplateRenderer::class);
        $plainBody = strip_tags($renderer->renderRichHtml($this->body));

        $rendered = $renderer->render(
            'newsletter',
            $this->campaignTitle,
            '{{ campaign_body }}',
            ['campaign_title' => $this->campaignTitle, 'campaign_body' => $plainBody],
        );

        return new Envelope(subject: $rendered['subject']);
    }

    public function content(): Content
    {
        $renderer = app(EmailTemplateRenderer::class);
        $body = $renderer->renderRichHtml($this->body);

        $rendered = $renderer->render(
            'newsletter',
            $this->campaignTitle,
            '{{ campaign_body }}',
            ['campaign_title' => $this->campaignTitle, 'campaign_body' => strip_tags($body)],
            ['campaign_body' => $body],
        );

        if ($rendered['template_enabled']) {
            return new Content(
                view: 'emails.custom-template',
                with: [
                    'emailSubject' => $rendered['subject'],
                    'htmlBody' => $rendered['html'],
                ],
            );
        }

        return new Content(
            view: 'emails.newsletter-campaign',
            with: ['campaignTitle' => $this->campaignTitle, 'body' => $body],
        );
    }
}
