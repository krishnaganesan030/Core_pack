<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Filament\Support\ActivityLogFormatter;
use App\Filament\Support\DateRangeFilter;
use App\Models\ActivityLog;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        $formatter = app(ActivityLogFormatter::class);

        return $table
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('M j, Y g:i A')->sortable(),
                TextColumn::make('user.name')->label('Changed by')->placeholder('System')->searchable(),
                TextColumn::make('action')->label('Action')->formatStateUsing(fn (?string $state): string => $state ? Str::headline($state) : '—')->searchable()->badge(),
                TextColumn::make('subject_type')->label('Record type')->formatStateUsing(fn (?string $state): string => $state ? Str::headline(class_basename($state)) : '—')->searchable(),
                TextColumn::make('subject_id')->label('Record ID')->searchable(),
                TextColumn::make('changed_fields_summary')
                    ->label('Changed fields')
                    ->state(fn (ActivityLog $record): string => $formatter->summaryFields($record))
                    ->wrap(),
                TextColumn::make('previous_summary')
                    ->label('Previous values')
                    ->state(fn (ActivityLog $record): string => $formatter->summaryValues($record, 'previous'))
                    ->wrap(),
                TextColumn::make('new_summary')
                    ->label('New values')
                    ->state(fn (ActivityLog $record): string => $formatter->summaryValues($record, 'new'))
                    ->wrap(),
                TextColumn::make('ip_address')->label('IP address')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Action')
                    ->options(fn (): array => ActivityLog::query()
                        ->whereNotNull('action')
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action')
                        ->mapWithKeys(fn (string $action): array => [$action => Str::headline($action)])
                        ->all()),
                SelectFilter::make('subject_type')
                    ->label('Record type')
                    ->options(fn (): array => ActivityLog::query()
                        ->whereNotNull('subject_type')
                        ->distinct()
                        ->orderBy('subject_type')
                        ->pluck('subject_type')
                        ->mapWithKeys(fn (string $type): array => [$type => Str::headline(class_basename($type))])
                        ->all()),
                DateRangeFilter::make(['created_at' => 'Changed date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                ViewAction::make()
                    ->label('View changes')
                    ->modalHeading('Activity timeline')
                    ->modalWidth('3xl')
                    ->mutateRecordDataUsing(fn (array $data, ActivityLog $record): array => array_merge(
                        $data,
                        ['actor_name' => $record->user?->name ?? 'System'],
                    ))
                    ->schema([
                        View::make('filament.modals.activity-log-timeline'),
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
