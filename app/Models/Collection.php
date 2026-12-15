<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Collection extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'image_path', 'image_alt_text', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('catalog_collections_payload'));
        static::deleted(fn () => Cache::forget('catalog_collections_payload'));
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_product')->withPivot('sort_order');
    }

    public function collectionProducts(): HasMany
    {
        return $this->hasMany(CollectionProduct::class)->orderBy('sort_order');
    }
}
