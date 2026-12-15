<?php

namespace App\Models;

use App\Models\Concerns\HasMediaAssets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class CmsPage extends Model
{
    use HasMediaAssets;
    protected $fillable = ['title', 'slug', 'page_key', 'page_type', 'body', 'description', 'featured_image_path', 'status', 'is_active', 'meta_title', 'meta_description', 'source_metadata', 'published_at'];

    protected function casts(): array
    {
        return [
            'source_metadata' => 'array',
            'published_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ContentSection::class, 'page_key', 'page_key');
    }

    protected static function booted(): void
    {
        static::saved(fn (CmsPage $page) => $page->forgetPublicContentCache());
        static::deleted(fn (CmsPage $page) => $page->forgetPublicContentCache());
    }

    private function forgetPublicContentCache(): void
    {
        $keys = array_unique(array_filter([$this->page_key, $this->getOriginal('page_key')]));
        foreach ($keys as $key) {
            if (is_string($key) && $key !== '') {
                Cache::forget('cms:page:sections:'.$key);
                Cache::forget('cms:page:sections:v2:'.$key);
                Cache::forget('cms:page:status:'.$key);
                Cache::forget('site_sections_'.$key);
            }
        }

        Cache::forget('site_policies_payload');
        Cache::forget('site_footer_payload');

        $slugs = array_unique(array_filter([$this->slug, $this->getOriginal('slug')]));
        foreach ($slugs as $slug) {
            if (is_string($slug) && $slug !== '') {
                Cache::forget('site_policy_'.$slug.'_payload');
            }
        }
    }
}
