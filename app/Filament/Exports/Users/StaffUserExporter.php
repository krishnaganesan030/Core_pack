<?php

namespace App\Filament\Exports\Users;

use App\Models\User;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class StaffUserExporter extends Exporter
{
    protected static ?string $model = User::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->preventFormulaInjection(),
            ExportColumn::make('email')->preventFormulaInjection(),
            ExportColumn::make('phone')->preventFormulaInjection(),
            ExportColumn::make('role'),
            ExportColumn::make('is_active'),
            ExportColumn::make('permissions')->state(fn (User $record): string => implode(', ', $record->permissions ?? []))->preventFormulaInjection(),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Staff export completed: '.Number::format($export->successful_rows).' rows exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' rows failed to export.';
        }

        return $body;
    }
}
