<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'alt_text', 'sort_order', 'is_primary'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_primary' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductImage $image): void {
            if (! empty($image->path)) {
                $rawPath = is_array($image->path) ? (reset($image->path) ?: '') : (string) $image->path;
                $image->path = ltrim(str_replace('\\', '/', $rawPath), '/');
            }

            if (! $image->is_primary && ! static::where('product_id', $image->product_id)->where('is_primary', true)->where('id', '!=', $image->id ?? 0)->exists()) {
                $image->is_primary = true;
            }
        });

        $forgetCache = function (): void {
            Cache::forget('site_home_payload');
            Cache::forget('site_home_payload_v2');
            Cache::forget('site_sections_home');
            Cache::forget('site_sections_v2_home');
        };

        static::saved($forgetCache);
        static::deleted($forgetCache);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
