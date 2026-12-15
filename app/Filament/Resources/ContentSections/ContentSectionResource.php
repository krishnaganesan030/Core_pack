<?php

namespace App\Filament\Resources\ContentSections;

use App\Filament\Resources\BaseShopResource;
use App\Filament\Resources\ContentSections\Pages\CreateContentSection;
use App\Filament\Resources\ContentSections\Pages\EditContentSection;
use App\Filament\Resources\ContentSections\Pages\ListContentSections;
use App\Filament\Resources\ContentSections\Schemas\ContentSectionForm;
use App\Filament\Resources\ContentSections\Tables\ContentSectionsTable;
use App\Models\ContentSection;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ContentSectionResource extends BaseShopResource
{
    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Page Sections';

    protected static ?string $modelLabel = 'page section';

    protected static ?string $pluralModelLabel = 'page sections';

    protected static ?string $slug = 'content-sections';

    protected static ?string $model = ContentSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ContentSectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContentSectionsTable::configure($table);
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
            'index' => ListContentSections::route('/'),
            'create' => CreateContentSection::route('/create'),
            'edit' => EditContentSection::route('/{record}/edit'),
        ];
    }
}
