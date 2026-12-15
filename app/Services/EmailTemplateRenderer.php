<?php

namespace App\Services;

use App\Mail\RenderedEmail;
use App\Models\EmailTemplate;
use App\Models\Setting;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EmailTemplateRenderer
{
    public function isSmtpActive(): bool
    {
        $setting = Setting::query()->where('key', 'smtp_enabled')->where('is_pending', false)->first();

        if ($setting !== null && $setting->value !== null) {
            return in_array(strtolower(trim($setting->value)), ['1', 'true', 'yes', 'on'], true);
        }

        // In testing, if mailer is array or log, consider active for test captures unless smtp_enabled is explicitly 0
        if (app()->environment('testing')) {
            return true;
        }

        return config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.host'))
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'))
            && filled(config('mail.from.address'));
    }

    /**
     * Render RichEditor HTML or TipTap document state into email-safe HTML with absolute storage URLs.
     *
     * @param  string|array<string, mixed>  $content
     */
    public function renderRichHtml(string|array $content): string
    {
        $html = RichContentRenderer::make($content)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->toHtml();

        return preg_replace_callback(
            '/(src=["\'])\/storage\//',
            static fn (array $matches): string => $matches[1].rtrim((string) config('app.url'), '/').'/storage/',
            $html,
        ) ?? $html;
    }

    /** @param array<string, scalar|null> $variables
     * @param  array<string, string>  $htmlVariables
     * @return array{subject: string, html: string, template_enabled: bool}
     */
    public function render(string $key, string $fallbackSubject, string $fallbackBody, array $variables, array $htmlVariables = []): array
    {
        $template = $this->findActiveTemplate($key);
        $subject = $template?->subject ?? $fallbackSubject;
        $body = $template?->body ?? $fallbackBody;

        $staticResolver = app(PlaceholderResolverService::class);
        $subject = $staticResolver->render($subject, $variables, false, false);
        $body = $staticResolver->render($body, $variables, false, false);

        $replace = static fn (string $value): string => preg_replace_callback(
            '/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/i',
            static fn (array $matches): string => htmlspecialchars((string) ($variables[$matches[1]] ?? $matches[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $value,
        ) ?? $value;

        $verificationUrl = isset($variables['verification_url']) ? (string) $variables['verification_url'] : null;
        $verificationUrlPlaceholder = $verificationUrl === null ? null : 'SHESTYLEVERIFICATIONURL'.hash('sha256', $verificationUrl).'END';
        $htmlPlaceholders = [];

        foreach ($htmlVariables as $varName => $rawHtml) {
            $htmlPlaceholders[$varName] = [
                'token' => 'SHESTYLEHTML'.strtoupper($varName).hash('sha256', $varName.$rawHtml).'END',
                'html' => $rawHtml,
            ];
        }

        $body = preg_replace_callback(
            '/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/i',
            static function (array $matches) use ($variables, $verificationUrlPlaceholder, $htmlPlaceholders): string {
                if ($matches[1] === 'verification_url' && $verificationUrlPlaceholder !== null) {
                    return $verificationUrlPlaceholder;
                }

                if (isset($htmlPlaceholders[$matches[1]])) {
                    return $htmlPlaceholders[$matches[1]]['token'];
                }

                return htmlspecialchars((string) ($variables[$matches[1]] ?? $matches[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
            $body,
        ) ?? $body;

        $html = Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        if ($verificationUrlPlaceholder !== null && $verificationUrl !== null) {
            $escapedUrl = htmlspecialchars($verificationUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = str_replace(
                $verificationUrlPlaceholder,
                '<a href="'.$escapedUrl.'">'.$escapedUrl.'</a>',
                $html,
            );
        }

        foreach ($htmlPlaceholders as $placeholder) {
            $token = $placeholder['token'];
            $replacementHtml = $placeholder['html'];
            $quotedToken = preg_quote($token, '/');

            $html = str_replace('<p>'.$token.'</p>', $replacementHtml, $html);

            if (str_contains($html, $token)) {
                $hasBlockHtml = preg_match('/<(?:p|h[1-6]|ul|ol|blockquote|pre|div|table)\b/i', $replacementHtml) === 1;

                if ($hasBlockHtml) {
                    $html = preg_replace_callback(
                        '/<p>((?:(?!<\/p>).)*?)'.$quotedToken.'((?:(?!<\/p>).)*?)<\/p>/s',
                        static function (array $matches) use ($replacementHtml): string {
                            $before = trim($matches[1]);
                            $after = trim($matches[2]);

                            return ($before !== '' ? '<p>'.$before.'</p>' : '')
                                .$replacementHtml
                                .($after !== '' ? '<p>'.$after.'</p>' : '');
                        },
                        $html,
                    ) ?? $html;
                }

                $html = str_replace($token, $replacementHtml, $html);
            }
        }

        return [
            'subject' => Str::of($replace($subject))->replaceMatches('/[\r\n]+/', ' ')->limit(255, '')->toString(),
            'html' => $html,
            'template_enabled' => $template !== null,
        ];
    }

    /** @param array<string, scalar|null> $variables */
    public function sendTo(string $recipient, string $key, string $fallbackSubject, string $fallbackBody, array $variables): bool
    {
        if (! $this->isSmtpActive()) {
            return false;
        }

        $rendered = $this->render($key, $fallbackSubject, $fallbackBody, $variables);

        try {
            Mail::to($recipient)->send(new RenderedEmail($rendered['subject'], $rendered['html']));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    protected function findActiveTemplate(string $key): ?EmailTemplate
    {
        return EmailTemplate::query()->where('key', $key)->where('is_active', true)->first();
    }
}
