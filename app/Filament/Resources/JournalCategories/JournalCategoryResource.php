<?php

namespace App\Filament\Resources\JournalCategories;

use App\Filament\Resources\BaseShopResource;
use App\Filament\Resources\JournalCategories\Pages\CreateJournalCategory;
use App\Filament\Resources\JournalCategories\Pages\EditJournalCategory;
use App\Filament\Resources\JournalCategories\Pages\ListJournalCategories;
use App\Filament\Resources\JournalCategories\Schemas\JournalCategoryForm;
use App\Filament\Resources\JournalCategories\Tables\JournalCategoriesTable;
use App\Models\BlogCategory;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class JournalCategoryResource extends BaseShopResource
{
    protected static ?string $model = BlogCategory::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Journal Categories';

    protected static ?string $modelLabel = 'Journal Category';

    protected static ?string $pluralModelLabel = 'Journal Categories';

    protected static ?string $slug = 'journal-categories';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    public static function form(Schema $schema): Schema
    {
        return JournalCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JournalCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && ! $record->blogs()->withTrashed()->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalCategories::route('/'),
            'create' => CreateJournalCategory::route('/create'),
            'edit' => EditJournalCategory::route('/{record}/edit'),
        ];
    }
}
