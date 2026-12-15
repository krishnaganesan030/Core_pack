<?php

namespace App\Filament\Pages;

use App\Models\ActivityLog;
use App\Services\TrustedCatalogCleanupService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class CatalogCleanup extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTrash;

    protected static ?string $navigationLabel = 'Catalog Cleanup';

    protected static ?string $title = 'Trusted Admin & Catalog Cleanup';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 95;

    protected string $view = 'filament.pages.catalog-cleanup';

    public string $confirmationPhrase = '';

    public string $turnstileToken = '';

    /** @var array<string, mixed> */
    public array $preview = [];

    /** @var array<string, mixed>|null */
    public ?array $lastResult = null;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return false;
    }

    public function mount(TrustedCatalogCleanupService $service): void
    {
        if (! $service->isTrustedAdmin(Auth::user())) {
            $this->logUnauthorizedAttempt();
            abort(403, 'Only the configured trusted admin can access Catalog Cleanup.');
        }

        $this->preview = $service->preview();
    }

    public function refreshPreview(TrustedCatalogCleanupService $service): void
    {
        if (! $service->isTrustedAdmin(Auth::user())) {
            $this->logUnauthorizedAttempt();
            abort(403);
        }

        $this->preview = $service->preview();
    }

    public function runCleanup(TrustedCatalogCleanupService $service): void
    {
        $user = Auth::user();
        if (! $service->isTrustedAdmin($user)) {
            $this->logUnauthorizedAttempt();
            abort(403, 'Unauthorized.');
        }

        if (trim($this->confirmationPhrase) !== TrustedCatalogCleanupService::CONFIRMATION_PHRASE) {
            $this->addError('confirmationPhrase', 'Please type "'.TrustedCatalogCleanupService::CONFIRMATION_PHRASE.'" exactly to confirm.');

            return;
        }

        $turnstile = $service->verifyTurnstile($this->turnstileToken, request()->ip());
        if (! $turnstile['success']) {
            $this->addError('turnstileToken', $turnstile['message']);
            $this->turnstileToken = '';
            $this->dispatch('reset-turnstile');

            return;
        }

        $this->lastResult = $service->execute($user, (string) request()->ip());
        $this->preview = $service->preview();
        $this->confirmationPhrase = '';
        $this->turnstileToken = '';
        $this->dispatch('reset-turnstile');

        Notification::make()
            ->title('Catalog cleanup completed')
            ->body("Deleted {$this->lastResult['products_deleted']} products, {$this->lastResult['categories_deleted']} categories, and {$this->lastResult['media_deleted']} media files. All orders preserved.")
            ->success()
            ->send();
    }

    private function logUnauthorizedAttempt(): void
    {
        $user = Auth::user();
        ActivityLog::query()->create([
            'actor_id' => $user?->id,
            'action' => 'catalog.cleanup.unauthorized',
            'description' => 'Unauthorized attempt to access or execute catalog cleanup.',
            'properties' => [
                'email' => $user?->email,
                'ip_address' => request()->ip(),
            ],
        ]);
    }
}
