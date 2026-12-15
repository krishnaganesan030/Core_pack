<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class NavigationItem extends Model
{
    protected $fillable = ['parent_id', 'location', 'label', 'url', 'sort_order', 'is_visible', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_visible' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget('site_navigation_header_payload');
            Cache::forget('site_navigation_footer_payload');
            Cache::forget('site_footer_payload');
        });

        static::deleted(function (): void {
            Cache::forget('site_navigation_header_payload');
            Cache::forget('site_navigation_footer_payload');
            Cache::forget('site_footer_payload');
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
