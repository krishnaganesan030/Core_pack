<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BulkAssetTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /** @return list<string> */
    public function headings(): array
    {
        return [
            'sku',
            'asset_type',
            'collection',
            'asset_sources',
            'alt_text',
            'sort_order',
        ];
    }

    /** @return list<list<string|int>> */
    public function array(): array
    {
        return [
            ['ACC-BAG-001', 'primary_image', 'primary_image', 'bag-front.jpg', 'Structured Leather Tote Bag', 0],
            ['ACC-BAG-001', 'gallery_image', 'gallery', 'bag-side.jpg|bag-detail.jpg', 'Structured Leather Tote Bag View', 1],
            ['ACC-BAG-001', 'product_video', 'videos', 'bag-showcase.mp4', 'Structured Leather Tote Video', 0],
        ];
    }
}
