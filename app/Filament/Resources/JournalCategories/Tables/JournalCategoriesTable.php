<?php

namespace App\Filament\Resources\JournalCategories\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JournalCategoriesTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('row_index')
                    ->label('#')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->label('Category Name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->extraAttributes(['class' => 'ss-col-name']),

                TextColumn::make('blogs_count')
                    ->counts('blogs')
                    ->label('Total Journals')
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('sort_order')
                    ->label('Sort Order')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->formatStateUsing(function (?string $state): string {
                        $status = strtolower($state ?? 'active');
                        $isActive = in_array($status, ['active', 'published'], true);
                        $badgeClass = $isActive ? 'ss-status-published' : 'ss-status-draft';
                        $label = $isActive ? 'Active' : 'Inactive';

                        return '<span class="ss-status-badge '.$badgeClass.'"><span class="ss-badge-dot">●</span> '.e($label).'</span>';
                    })
                    ->html(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->sortable()
                    ->dateTime('M j, Y'),

                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->sortable()
                    ->dateTime('M j, Y'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'active') {
                            return $query->whereIn('status', ['active', 'published']);
                        }
                        if ($value === 'inactive') {
                            return $query->whereIn('status', ['inactive', 'draft']);
                        }

                        return $query;
                    })
                    ->placeholder('All Status'),

                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->searchable(['slug'])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->color('danger')
                    ->slideOver(false)
                    ->modalWidth('lg')
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-edit']),
                DeleteAction::make()
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->color('danger')
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-delete']),
            ])
            ->defaultSort('sort_order', 'asc')
            ->deferLoading(false)
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('journal category')->pluralModelLabel('categories');

        return SheStyleUi::decorateListTable($table);
    }
}
