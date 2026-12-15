<?php

namespace App\Filament\Resources\Blogs\Tables;

use App\Filament\Resources\Blogs\BlogResource;
use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\Blog;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class BlogsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('row_index')
                    ->label('#')
                    ->rowIndex(),

                TextColumn::make('cover_image_path')
                    ->label('Featured Image')
                    ->formatStateUsing(function (?string $state, Blog $record): string {
                        $imageUrl = match (true) {
                            blank($state) => null,
                            str_starts_with($state, 'https://') || str_starts_with($state, 'http://') => $state,
                            file_exists(public_path($state)) => asset($state),
                            Storage::disk('public')->exists($state) => Storage::disk('public')->url($state),
                            default => null,
                        };

                        if ($imageUrl === null) {
                            return '<span class="ss-table-img-empty">No source image</span>';
                        }

                        return '<div class="ss-table-img-wrap"><img src="'.e($imageUrl).'" alt="'.e($record->cover_image_alt_text ?: $record->title).'" class="ss-table-img" /></div>';
                    })
                    ->html(),

                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->extraAttributes(['class' => 'ss-col-name']),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('Uncategorised')
                    ->sortable(),

                TextColumn::make('author_name')->label('Author')->placeholder('—')->toggleable(),

                TextColumn::make('reading_time_minutes')->label('Reading time')->suffix(' min')->placeholder('Derived')->toggleable(),

                TextColumn::make('is_featured')
                    ->label('Featured')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => $state
                        ? '<span class="ss-status-badge ss-status-published"><span class="ss-badge-dot">●</span> Featured</span>'
                        : '<span class="text-xs text-slate-400">—</span>')
                    ->html(),

                TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->formatStateUsing(function (?string $state): string {
                        $status = strtolower($state ?? 'active');
                        $isActive = in_array($status, ['published', 'active'], true);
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
                SelectFilter::make('blog_category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->placeholder('All Categories'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->query(function ($query, array $data) {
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
            ->recordUrl(fn ($record): string => BlogResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->color('danger')
                    ->url(fn ($record): string => BlogResource::getUrl('edit', ['record' => $record]))
                    ->visible(fn ($record): bool => BlogResource::canEdit($record))
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-edit']),
                DeleteAction::make()
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->color('danger')
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-delete']),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->deferLoading(false)
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('journal')->pluralModelLabel('journals');

        return SheStyleUi::decorateListTable($table);
    }
}
