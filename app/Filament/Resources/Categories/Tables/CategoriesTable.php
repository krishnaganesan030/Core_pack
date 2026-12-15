<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->contentGrid(null)
            ->modifyQueryUsing(function (Builder $query, Table $table) {
                if (! $table->getSortColumn()) {
                    $query->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, sort_order, name');
                }
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Category Name')
                    ->searchable()
                    ->sortable()
                    ->weight(fn (Category $record): string => $record->parent_id === null ? 'bold' : 'medium')
                    ->color(fn (Category $record): string => $record->parent_id === null ? 'primary' : 'gray')
                    ->formatStateUsing(fn (string $state, Category $record): string => $record->parent_id !== null ? "↳ {$state}" : "📁 {$state}"),
                TextColumn::make('parent.name')
                    ->label('Category Level')
                    ->badge()
                    ->color(fn (Category $record): string => $record->parent_id === null ? 'gray' : 'info')
                    ->state(fn (Category $record): string => $record->parent ? "Subcategory of {$record->parent->name}" : 'Category'),
                TextColumn::make('catalog_count')
                    ->label('Catalog Count')
                    ->badge()
                    ->color(fn (Category $record): string => $record->parent_id === null ? 'success' : 'primary')
                    ->state(function (Category $record): string {
                        if ($record->parent_id === null) {
                            $childIds = $record->children()->pluck('id')->all();
                            $total = Product::query()
                                ->whereIn('category_id', array_merge([$record->id], $childIds))
                                ->count();

                            return "{$total} Total Products";
                        }

                        $count = $record->products()->count();

                        return "{$count} Products";
                    }),
                TextColumn::make('sort_order')
                    ->label('Display Order')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state): string => "Order #{$state}")
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                ImageColumn::make('image_path')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->square()
                    ->size(48)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label('Category Level')
                    ->options([
                        'parent' => 'Main Categories (5)',
                        'sub' => 'Subcategories (12)',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'parent' => $query->whereNull('parent_id'),
                        'sub' => $query->whereNotNull('parent_id'),
                        default => $query,
                    }),
                SelectFilter::make('parent_id')
                    ->label('Parent Category')
                    ->relationship('parent', 'name'),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive']),
                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')->label('Change status')->schema([
                        Select::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive'])->required(),
                    ])->action(fn (Collection $records, array $data): int => $records->each->update(['is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)])->count()),
                    DeleteBulkAction::make()->label('Delete selected')->requiresConfirmation(),
                ])->label('Bulk actions'),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Edit Category'),
                DeleteAction::make()
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->tooltip('Delete Category')
                    ->requiresConfirmation(),
            ])
            ->defaultPaginationPageOption(50)
            ->paginationPageOptions([25, 50, 100]);

        return SheStyleUi::decorateListTable($table);
    }
}
