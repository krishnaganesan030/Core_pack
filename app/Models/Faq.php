<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Faq extends Model
{
    protected $fillable = ['category', 'question', 'answer', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget('site_faqs_payload');
            Cache::forget('site_faq_page_payload');
        });
        static::deleted(function (): void {
            Cache::forget('site_faqs_payload');
            Cache::forget('site_faq_page_payload');
        });
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'category', 'name');
    }
}
