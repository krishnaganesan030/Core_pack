<?php

namespace App\Models;

use App\Models\Concerns\HasMediaAssets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasMediaAssets;
    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'image_path', 'image_alt_text', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $forgetCache = function (): void {
            Cache::forget('catalog_categories_payload_v2');
            Cache::forget('site_home_payload');
            Cache::forget('site_home_payload_v2');
            Cache::forget('site_sections_home');
            Cache::forget('site_sections_v2_home');
        };

        static::saved($forgetCache);
        static::deleted($forgetCache);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
