<?php

namespace App\Filament\Pages;

use App\Services\AdminThemeService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ThemeSettings extends Page
{
    protected string $view = 'filament.pages.theme-settings';

    protected static ?string $title = 'Appearance & Theme';

    protected static ?string $slug = 'appearance';

    protected static ?string $navigationLabel = 'Appearance';

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public string $selectedTheme = AdminThemeService::THEME_SHESTYLE;

    public function mount(): void
    {
        $this->authorizeSettingsAccess();
        $this->selectedTheme = AdminThemeService::getCurrentTheme();
    }

    public function selectTheme(string $theme): void
    {
        if (array_key_exists($theme, AdminThemeService::SUPPORTED_THEMES)) {
            $this->selectedTheme = $theme;
        }
    }

    public function applyTheme(): void
    {
        $this->authorizeSettingsAccess();

        AdminThemeService::setTheme($this->selectedTheme);

        $themeName = AdminThemeService::SUPPORTED_THEMES[$this->selectedTheme]['name'] ?? 'Theme';

        Notification::make()
            ->success()
            ->title("Applied {$themeName}")
            ->body('The admin panel appearance has been updated immediately.')
            ->send();

        $this->js("
            localStorage.setItem('shestyle-admin-theme', '{$this->selectedTheme}');
            document.cookie = 'admin_theme={$this->selectedTheme}; path=/; max-age=31536000; SameSite=Lax';
            window.location.reload();
        ");
    }

    public function quickToggle(): void
    {
        $this->authorizeSettingsAccess();

        $newTheme = AdminThemeService::toggleTheme();
        $this->selectedTheme = $newTheme;

        $themeName = AdminThemeService::SUPPORTED_THEMES[$newTheme]['name'] ?? 'Theme';

        Notification::make()
            ->success()
            ->title("Switched to {$themeName}")
            ->body('Refreshing interface...')
            ->send();

        $this->js("
            localStorage.setItem('shestyle-admin-theme', '{$newTheme}');
            document.cookie = 'admin_theme={$newTheme}; path=/; max-age=31536000; SameSite=Lax';
            window.location.reload();
        ");
    }

    private function authorizeSettingsAccess(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->canManage('settings')) {
            abort(403, 'Unauthorized access to admin appearance settings.');
        }
    }
}
