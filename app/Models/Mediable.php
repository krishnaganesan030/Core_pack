<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Mediable extends MorphPivot
{
    protected $table = 'mediables';

    public $incrementing = true;

    protected $fillable = [
        'media_asset_id',
        'mediable_type',
        'mediable_id',
        'collection',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }
}
