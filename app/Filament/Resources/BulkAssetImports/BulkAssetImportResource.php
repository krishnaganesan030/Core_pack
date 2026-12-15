<?php

namespace App\Filament\Resources\BulkAssetImports;

use App\Filament\Resources\BulkAssetImports\Pages\ListBulkAssetImports;
use App\Filament\Resources\BulkAssetImports\Tables\BulkAssetImportsTable;
use App\Models\BulkAssetImportBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class BulkAssetImportResource extends Resource
{
    protected static ?string $model = BulkAssetImportBatch::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'Bulk Asset Upload';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'Bulk Asset Import';

    protected static ?string $pluralModelLabel = 'Bulk Asset Uploads';

    protected static ?string $slug = 'bulk-asset-uploads';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    public static function canViewAny(): bool
    {
        return Auth::user()?->canManage('products.manage') ?? (Auth::user()?->isAdmin() ?? false);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('uploader');
    }

    public static function table(Table $table): Table
    {
        return BulkAssetImportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBulkAssetImports::route('/'),
        ];
    }
}
