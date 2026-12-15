<?php

namespace App\Models\Concerns;

use App\Models\MediaAsset;
use App\Models\Mediable;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaAssets
{
    public function mediaAssets(): MorphToMany
    {
        return $this->morphToMany(MediaAsset::class, 'mediable', 'mediables')
            ->using(Mediable::class)
            ->withPivot(['id', 'collection', 'sort_order'])
            ->orderByPivot('sort_order')
            ->withTimestamps();
    }

    public function mediaAssetsInCollection(string $collection): MorphToMany
    {
        return $this->mediaAssets()->wherePivot('collection', $collection);
    }

    public function attachMediaAsset(MediaAsset $asset, string $collection = 'default', int $sortOrder = 0, bool $replaceCollection = false): void
    {
        if ($replaceCollection) {
            Mediable::query()
                ->where('mediable_type', $this->getMorphClass())
                ->where('mediable_id', $this->getKey())
                ->where('collection', $collection)
                ->where('media_asset_id', '!=', $asset->id)
                ->delete();
        }

        Mediable::query()->updateOrCreate(
            [
                'media_asset_id' => $asset->id,
                'mediable_type' => $this->getMorphClass(),
                'mediable_id' => $this->getKey(),
                'collection' => $collection,
            ],
            [
                'sort_order' => $sortOrder,
            ]
        );
    }
}
