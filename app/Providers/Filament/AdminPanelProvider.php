<?php

namespace App\Providers\Filament;

use App\Filament\Auth\AdminLogin;
use App\Filament\Pages\IntegrationReadiness;
use App\Filament\Pages\MyProfile;
use App\Filament\Pages\Notifications;
use App\Filament\Pages\ShopDashboard;
use App\Filament\Pages\StoreSettings;
use App\Filament\Widgets\CommerceDashboard;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Components\Section;
use Filament\Support\Colors\Color;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\FiltersResetActionPosition;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        Table::configureUsing(static function (Table $table): void {
            $table
                ->filtersLayout(FiltersLayout::Modal)
                ->filtersTriggerAction(
                    fn (Action $action): Action => $action
                        ->slideOver()
                        ->modalHeading('Filter Records')
                        ->modalWidth('md')
                )
                ->filtersFormColumns(1)
                ->filtersResetActionPosition(FiltersResetActionPosition::Footer)
                ->searchable()
                ->searchPlaceholder('Search this list...');
        });

        CreateAction::configureUsing(static function (CreateAction $action): void {
            $action
                ->modal()
                ->slideOver()
                ->modalWidth('3xl');
        });

        EditAction::configureUsing(static function (EditAction $action): void {
            $action
                ->modal()
                ->slideOver()
                ->modalWidth('3xl');
        });

        ViewAction::configureUsing(static function (ViewAction $action): void {
            $action
                ->modal()
                ->slideOver()
                ->modalWidth('3xl');
        });

        Section::configureUsing(static function (Section $section): void {
            $section->columnSpan([
                'default' => 'full',
                'sm' => 'full',
                'md' => 'full',
                'lg' => 'full',
                'xl' => 'full',
                '2xl' => 'full',
            ]);
        });

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(AdminLogin::class)
            ->brandName('Accessories · Creative Company')
            ->brandLogo(fn () => ($adminLogo = rescue(fn () => Setting::query()->where('key', 'admin_logo')->where('is_pending', false)->value('value'), null, false))
                ? Storage::disk('public')->url($adminLogo)
                : view('filament.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->font('Inter')
            ->sidebarWidth('15rem')
            ->collapsedSidebarWidth('5rem')
            ->maxContentWidth('full')
            ->colors([
                'primary' => Color::hex('#111111'),
                'warning' => Color::hex('#A3E635'),
                'success' => Color::hex('#1F4D1A'),
                'gray' => Color::Zinc,
            ])
            ->globalSearch()
            ->databaseNotifications()
            ->userMenuItems([
                'profile' => fn (Action $action): Action => $action->label('My Profile')->url(fn (): string => MyProfile::getUrl()),
            ])
            ->themeSwitcher(false)
            ->breadcrumbs(false)
            ->darkMode(false)
            ->defaultThemeMode(ThemeMode::Light)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make()->label('Dashboard'),
                NavigationGroup::make()->label('Catalog'),
                NavigationGroup::make()->label('Sales'),
                NavigationGroup::make()->label('Content'),
                NavigationGroup::make()->label('Support'),
                NavigationGroup::make()->label('Email'),
                NavigationGroup::make()->label('System'),
            ])
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => view('filament.components.theme-head-init'))
            ->renderHook(PanelsRenderHook::BODY_START, fn () => view('filament.components.theme-head-init'))
            ->renderHook(PanelsRenderHook::FOOTER, fn () => view('filament.components.footer'))
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn () => view('filament.components.page-title'))
            ->renderHook(PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER, fn () => view('filament.components.content-view-switcher'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                ShopDashboard::class,
                StoreSettings::class,
                IntegrationReadiness::class,
                Notifications::class,
            ])
            ->widgets([
                CommerceDashboard::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
