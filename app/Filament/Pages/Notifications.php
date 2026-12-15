<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class Notifications extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Notifications';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected string $view = 'filament.pages.notifications';

    public static function canAccess(): bool
    {
        return Auth::user()?->canManage('notifications.manage') ?? false;
    }

    /** @return Collection<int, DatabaseNotification> */
    public function getNotifications(): Collection
    {
        return Auth::user()->notifications()->latest()->limit(100)->get();
    }

    public function markAsRead(string $notificationId): void
    {
        Auth::user()->notifications()->whereKey($notificationId)->firstOrFail()->markAsRead();
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }
}
