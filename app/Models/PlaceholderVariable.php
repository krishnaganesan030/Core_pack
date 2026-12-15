<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlaceholderVariable extends Model
{
    public const CACHE_KEY = 'ui_placeholder_registry_variables';

    public const CATEGORIES = [
        'general' => 'General',
        'customer' => 'Customer',
        'order' => 'Order',
        'product' => 'Product',
        'policy' => 'Policy',
        'email_sms' => 'Email / SMS',
    ];

    public const RESOLVER_TYPES = [
        'static_setting' => 'Static Setting',
        'model_attribute' => 'Model Attribute',
        'system_computed' => 'System Computed',
    ];

    protected $fillable = [
        'key',
        'token',
        'label',
        'category',
        'description',
        'sample_value',
        'default_fallback',
        'resolver_type',
        'resolver_config',
        'is_active',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'resolver_config' => 'array',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PlaceholderVariable $variable): void {
            $variable->key = strtolower(trim((string) $variable->key));
            $variable->token = '{{'.$variable->key.'}}';
        });

        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
