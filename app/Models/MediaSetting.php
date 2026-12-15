<?php

namespace App\Models;

use App\Enums\DuplicateHandlingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class MediaSetting extends Model
{
    public const CACHE_KEY = 'media_settings:singleton';

    protected $fillable = [
        'max_image_size_kb',
        'max_video_size_kb',
        'allowed_image_mimes',
        'allowed_video_mimes',
        'min_image_width',
        'min_image_height',
        'max_image_width',
        'max_image_height',
        'duplicate_handling_mode',
        'allow_external_urls_in_sheet',
        'max_zip_size_kb',
    ];

    protected function casts(): array
    {
        return [
            'max_image_size_kb' => 'integer',
            'max_video_size_kb' => 'integer',
            'allowed_image_mimes' => 'array',
            'allowed_video_mimes' => 'array',
            'min_image_width' => 'integer',
            'min_image_height' => 'integer',
            'max_image_width' => 'integer',
            'max_image_height' => 'integer',
            'allow_external_urls_in_sheet' => 'boolean',
            'max_zip_size_kb' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function current(): self
    {
        $attrs = Cache::remember(self::CACHE_KEY, 3600, function (): array {
            $record = static::query()->first() ?? static::query()->create([
                'max_image_size_kb' => 5120,
                'max_video_size_kb' => 25600,
                'allowed_image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
                'allowed_video_mimes' => ['mp4', 'webm'],
                'min_image_width' => 400,
                'min_image_height' => 400,
                'max_image_width' => 4096,
                'max_image_height' => 4096,
                'duplicate_handling_mode' => DuplicateHandlingMode::SkipAndReuse->value,
                'allow_external_urls_in_sheet' => true,
                'max_zip_size_kb' => 1048576,
            ]);

            return $record->getAttributes();
        });

        $instance = new static;
        $instance->setRawAttributes($attrs, true);
        $instance->exists = true;

        return $instance;
    }

    public function duplicateMode(): DuplicateHandlingMode
    {
        return DuplicateHandlingMode::tryFrom((string) $this->duplicate_handling_mode)
            ?? DuplicateHandlingMode::SkipAndReuse;
    }
}
