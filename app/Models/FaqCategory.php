<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class FaqCategory extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'status', 'sort_order'];

    protected static function booted(): void
    {
        static::updating(function (FaqCategory $category): void {
            if ($category->isDirty('name')) {
                Faq::query()->where('category', $category->getOriginal('name'))
                    ->update(['category' => $category->name]);
            }
        });

        static::saved(function (): void {
            Cache::forget('site_faqs_payload');
            Cache::forget('site_faq_page_payload');
        });

        static::deleted(function (): void {
            Cache::forget('site_faqs_payload');
            Cache::forget('site_faq_page_payload');
        });
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'category', 'name');
    }
}
