<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BulkAssetErrorReportExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /** @param list<array{row_number: int|string, sku: string, asset_type: string, asset_sources: string, failure_reason: string}> $failures */
    public function __construct(
        private readonly array $failures
    ) {}

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'row_number',
            'sku',
            'asset_type',
            'asset_sources',
            'failure_reason',
        ];
    }

    /** @return list<list<int|string>> */
    public function array(): array
    {
        return array_map(fn (array $f): array => [
            $f['row_number'],
            $f['sku'],
            $f['asset_type'],
            $f['asset_sources'],
            $f['failure_reason'],
        ], $this->failures);
    }
}
