<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaAsset extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'uuid',
        'title',
        'alt_text',
        'folder',
        'file_hash',
        'normalized_name',
        'original_filename',
        'mime_type',
        'file_size',
        'width',
        'height',
        'uploaded_by',
        'vendor_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'vendor_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset): void {
            if (empty($asset->uuid)) {
                $asset->uuid = (string) Str::uuid();
            }
            if (empty($asset->normalized_name) && ! empty($asset->original_filename)) {
                $asset->normalized_name = static::normalizeFilename($asset->original_filename);
            }
        });
    }

    public static function normalizeFilename(string $filename): string
    {
        $stem = pathinfo($filename, PATHINFO_FILENAME);

        return Str::slug($stem) ?: 'asset';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('asset_file')
            ->useDisk('public')
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 300, 300)
            ->format('webp')
            ->queued();

        $this->addMediaConversion('medium')
            ->fit(Fit::Contain, 800, 800)
            ->format('webp')
            ->queued();

        $this->addMediaConversion('large')
            ->fit(Fit::Contain, 1600, 1600)
            ->format('webp')
            ->queued();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function mediables(): HasMany
    {
        return $this->hasMany(Mediable::class, 'media_asset_id');
    }

    public function products(): MorphToMany
    {
        return $this->morphedByMany(Product::class, 'mediable', 'mediables')
            ->withPivot(['collection', 'sort_order'])
            ->withTimestamps();
    }

    public function cmsPages(): MorphToMany
    {
        return $this->morphedByMany(CmsPage::class, 'mediable', 'mediables')
            ->withPivot(['collection', 'sort_order'])
            ->withTimestamps();
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }

    public function relativePublicPath(): ?string
    {
        $media = $this->getFirstMedia('asset_file');
        if (! $media) {
            return null;
        }

        return ltrim($media->getPathRelativeToRoot(), '/');
    }

    public function fileUrl(): ?string
    {
        $rel = $this->relativePublicPath();

        return $rel ? '/storage/'.$rel : null;
    }

    public function previewUrl(): ?string
    {
        $media = $this->getFirstMedia('asset_file');
        if (! $media) {
            return null;
        }

        if ($this->isImage() && $media->hasGeneratedConversion('thumb')) {
            return '/storage/'.ltrim($media->getPathRelativeToRoot('thumb'), '/');
        }

        return $this->fileUrl();
    }

    public function activeAttachmentsCount(): int
    {
        return $this->mediables()->count();
    }
}
