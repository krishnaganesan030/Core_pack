<?php

namespace App\Filament\Resources\CancellationRequests;

use App\Filament\Resources\BaseShopResource;
use App\Filament\Resources\CancellationRequests\Pages\EditCancellationRequest;
use App\Filament\Resources\CancellationRequests\Pages\ListCancellationRequests;
use App\Filament\Resources\CancellationRequests\Schemas\CancellationRequestForm;
use App\Filament\Resources\CancellationRequests\Tables\CancellationRequestsTable;
use App\Models\CancellationRequest;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CancellationRequestResource extends BaseShopResource
{
    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Cancellations';

    protected static ?string $recordTitleAttribute = 'reason';

    protected static ?string $model = CancellationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CancellationRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CancellationRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order', 'user']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCancellationRequests::route('/'),
            'edit' => EditCancellationRequest::route('/{record}/edit'),
        ];
    }
}
