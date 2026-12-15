<?php

namespace App\Models;

use App\Models\Concerns\HasMediaAssets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Banner extends Model
{
    use HasMediaAssets;
    protected $fillable = ['title', 'description', 'image_path', 'image_alt_text', 'button_label', 'button_url', 'sort_order', 'is_active', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget('catalog_banners_payload');
            Cache::forget('site_home_payload');
        });
        static::deleted(function (): void {
            Cache::forget('catalog_banners_payload');
            Cache::forget('site_home_payload');
        });
    }
}
