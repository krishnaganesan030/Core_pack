<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Blog extends Model
{
    use SoftDeletes;

    protected $fillable = ['blog_category_id', 'title', 'slug', 'excerpt', 'body', 'editorial_highlight', 'cover_image_path', 'cover_image_alt_text', 'detail_image_path', 'status', 'is_featured', 'tags', 'sort_order', 'meta_title', 'meta_description', 'published_at', 'author_name', 'reading_time_minutes'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'reading_time_minutes' => 'integer', 'is_featured' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Blog $blog): void {
            if ($blog->published_at === null && in_array(strtolower((string) $blog->status), ['active', 'published'], true)) {
                $blog->published_at = now();
            }

            if ($blog->is_featured) {
                static::query()
                    ->when($blog->exists, fn ($q) => $q->whereKeyNot($blog->id))
                    ->where('is_featured', true)
                    ->update(['is_featured' => false]);
            }
        });

        $forgetCache = function (): void {
            Cache::forget('site_sections_journal');
            Cache::forget('site_sections_v2_journal');
            Cache::forget('site_sections_journal_detail');
            Cache::forget('site_sections_v2_journal_detail');
        };

        static::saved($forgetCache);
        static::deleted($forgetCache);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }
}
