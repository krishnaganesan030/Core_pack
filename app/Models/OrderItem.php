<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_variant_id', 'product_name', 'sku', 'image_path', 'image_alt_text', 'options', 'quantity', 'unit_price_minor', 'line_total_minor', 'tax_rate_basis_points', 'unit_tax_minor', 'line_subtotal_minor', 'line_tax_minor', 'line_total_with_tax_minor'];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'tax_rate_basis_points' => 'integer',
            'unit_tax_minor' => 'integer',
            'line_subtotal_minor' => 'integer',
            'line_tax_minor' => 'integer',
            'line_total_with_tax_minor' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
