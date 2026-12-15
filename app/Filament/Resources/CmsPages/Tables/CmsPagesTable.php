<?php

namespace App\Filament\Resources\CmsPages\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\CmsPage;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\CmsPages\CmsPageResource;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CmsPagesTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->recordClasses(fn (CmsPage $record): string => 'ss-cms-policy-card ss-cms-'.($record->slug ?? 'default'))
            ->columns([
                TextColumn::make('row_index')
                    ->label('#')
                    ->rowIndex()
                    ->alignCenter(),

                TextColumn::make('title')
                    ->label('Page Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->extraAttributes(['class' => 'ss-col-name text-slate-900']),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->sortable()
                    ->color('gray')
                    ->fontFamily('mono')
                    ->copyable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (?string $state): string {
                        $status = strtolower($state ?? 'draft');
                        $badgeClass = match ($status) {
                            'published', 'active' => 'ss-status-published',
                            'draft' => 'ss-status-draft',
                            default => 'ss-status-draft',
                        };

                        $label = match ($status) {
                            'published', 'active' => 'Published',
                            'draft' => 'Draft',
                            default => 'Draft',
                        };

                        return '<span class="ss-status-badge '.$badgeClass.'"><span class="ss-badge-dot">●</span> '.e($label).'</span>';
                    })
                    ->html(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->sortable()
                    ->alignCenter()
                    ->dateTime('M j, Y')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->sortable()
                    ->alignCenter()
                    ->dateTime('M j, Y'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'published' => 'Published',
                        'draft' => 'Draft',
                    ])
                    ->placeholder('All Status'),

                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                Action::make('edit')
                    ->url(fn ($record): string => CmsPageResource::getUrl('edit', ['record' => $record]))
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
            ->defaultSort('updated_at', 'desc')
            ->deferLoading(false)
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('CMS page')->pluralModelLabel('pages');

        return SheStyleUi::decorateListTable($table);
    }
}
