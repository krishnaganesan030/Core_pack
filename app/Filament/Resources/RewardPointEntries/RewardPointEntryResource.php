<?php

namespace App\Filament\Resources\RewardPointEntries;

use App\Filament\Resources\BaseShopResource;
use App\Filament\Resources\RewardPointEntries\Pages\ListRewardPointEntries;
use App\Filament\Resources\RewardPointEntries\Schemas\RewardPointEntryForm;
use App\Filament\Resources\RewardPointEntries\Tables\RewardPointEntriesTable;
use App\Models\RewardPointEntry;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RewardPointEntryResource extends BaseShopResource
{
    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = RewardPointEntry::class;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RewardPointEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RewardPointEntriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardPointEntries::route('/'),
        ];
    }
}
