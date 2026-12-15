<?php

namespace App\Filament\Resources\ProductAttributes\Tables;

use App\Filament\Support\DateRangeFilter;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ProductAttributesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('options')->formatStateUsing(function (mixed $state): string {
                    if (is_string($state)) {
                        $decoded = json_decode($state, true);
                        $state = is_array($decoded) ? $decoded : [$state];
                    }

                    return implode(', ', is_array($state) ? array_map(static fn (mixed $value): string => (string) $value, $state) : []);
                })->limit(60),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(['text' => 'Text', 'number' => 'Number', 'select' => 'Select', 'color' => 'Color']),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive']),
                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')->label('Change status')->schema([
                        Select::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive'])->required(),
                    ])->action(fn (Collection $records, array $data): int => $records->each->update([
                        'is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
                    ])->count()),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
