<?php

namespace App\Filament\Resources\Faqs\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\Faq;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FaqsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('row_index')
                    ->label('#')
                    ->rowIndex(),

                TextColumn::make('question')
                    ->label('Question')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->extraAttributes(['class' => 'ss-col-name']),

                TextColumn::make('category')
                    ->label('Category')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Sort Order')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('is_published')
                    ->label('Status')
                    ->sortable()
                    ->formatStateUsing(function ($state): string {
                        $isActive = (bool) $state;
                        $badgeClass = $isActive ? 'ss-status-published' : 'ss-status-draft';
                        $label = $isActive ? 'Active' : 'Inactive';

                        return '<span class="ss-status-badge '.$badgeClass.'"><span class="ss-badge-dot">●</span> '.$label.'</span>';
                    })
                    ->html(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->sortable()
                    ->dateTime('M j, Y'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(fn (): array => Faq::query()->distinct()->whereNotNull('category')->pluck('category', 'category')->all())
                    ->placeholder('All Categories'),

                SelectFilter::make('is_published')
                    ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ])
                    ->placeholder('All Status'),

                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->color('danger')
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

        $table->modelLabel('FAQ')->pluralModelLabel('FAQs');

        return SheStyleUi::decorateListTable($table);
    }
}
