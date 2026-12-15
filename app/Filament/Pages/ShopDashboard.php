<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CommerceDashboard;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

class ShopDashboard extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    public function getColumns(): int|array
    {
        return 1;
    }

    public function getWidgets(): array
    {
        return [CommerceDashboard::class];
    }
}
