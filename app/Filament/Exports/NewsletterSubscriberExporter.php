<?php

namespace App\Filament\Exports;

use App\Models\NewsletterSubscriber;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class NewsletterSubscriberExporter extends Exporter
{
    protected static ?string $model = NewsletterSubscriber::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('email')->preventFormulaInjection(),
            ExportColumn::make('subscribed_at'),
            ExportColumn::make('unsubscribed_at'),
            ExportColumn::make('status')->state(fn (NewsletterSubscriber $record): string => $record->unsubscribed_at ? 'unsubscribed' : 'subscribed'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Newsletter subscriber export completed: '.Number::format($export->successful_rows).' rows exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' rows failed to export.';
        }

        return $body;
    }

    public function getFormats(): array
    {
        return [ExportFormat::Csv, ExportFormat::Xlsx];
    }
}
