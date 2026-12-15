<?php

namespace App\Filament\Pages;

use App\Mail\SmtpTestEmail;
use App\Services\IntegrationReadinessService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Throwable;

class IntegrationReadiness extends Page
{
    protected string $view = 'filament.pages.integration-readiness';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Integration Readiness';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    /**
     * @return array<int, array{area: string, status: string, detail: string}>
     */
    protected function getViewData(): array
    {
        return ['statuses' => app(IntegrationReadinessService::class)->statuses()];
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label('Send test email to my account')
                ->requiresConfirmation()
                ->visible(fn (): bool => (string) config('mail.default') === 'smtp'
                    && filled(config('mail.mailers.smtp.host'))
                    && filled(config('mail.mailers.smtp.username'))
                    && filled(config('mail.mailers.smtp.password'))
                    && filled(config('mail.from.address')))
                ->action(function (): void {
                    $user = Auth::user();

                    if (! $user || ! filled($user->email)) {
                        Notification::make()->danger()->title('A valid administrator email is required.')->send();

                        return;
                    }

                    try {
                        Mail::mailer('smtp')->to($user->email)->send(new SmtpTestEmail(
                            recipientEmail: $user->email,
                            smtpHost: config('mail.mailers.smtp.host'),
                            fromEmail: config('mail.from.address'),
                            fromSenderName: config('mail.from.name'),
                        ));
                    } catch (Throwable) {
                        Notification::make()
                            ->danger()
                            ->title('SMTP test could not be accepted by the configured transport.')
                            ->body('Check the SMTP host, port, credentials, encryption and sender configuration.')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('SMTP transport accepted the test message.')
                        ->body('This confirms transport acceptance only; verify that the message reaches your mailbox.')
                        ->send();
                }),
        ];
    }
}
