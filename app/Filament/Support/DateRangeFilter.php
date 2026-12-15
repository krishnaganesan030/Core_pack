<?php

namespace App\Filament\Support;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

final class DateRangeFilter
{
    /**
     * @param  array<string, string>  $dateColumns
     */
    public static function make(array $dateColumns): Filter
    {
        $firstDateColumn = array_key_first($dateColumns);
        $hasMultipleDateColumns = count($dateColumns) > 1;

        $schema = [];

        if ($hasMultipleDateColumns) {
            $schema[] = Select::make('column')
                ->label('Date field')
                ->options($dateColumns)
                ->default($firstDateColumn)
                ->required();
        }

        $schema[] = DateTimePicker::make('from')->label('From')->withoutSeconds();
        $schema[] = DateTimePicker::make('to')->label('To')->afterOrEqual('from')->withoutSeconds();

        return Filter::make('date_range')
            ->label('Date range')
            ->schema($schema)
            ->columns($hasMultipleDateColumns ? 3 : 2)
            ->query(function (Builder $query, array $data) use ($dateColumns, $firstDateColumn): Builder {
                $dateColumn = $data['column'] ?? $firstDateColumn;

                if (! is_string($dateColumn) || ! array_key_exists($dateColumn, $dateColumns)) {
                    return $query;
                }

                return $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where($dateColumn, '>=', $date))
                    ->when($data['to'] ?? null, fn (Builder $query, string $date): Builder => $query->where($dateColumn, '<=', $date));
            });
    }
}
