<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class UiFieldConfig extends Model
{
    public const CACHE_KEY = 'ui_placeholder_registry_field_configs';

    public const MODULES = [
        'product_form' => 'Product Form',
        'vendor_onboarding' => 'Vendor Onboarding',
        'return_request' => 'Return Request',
        'checkout_slot' => 'Checkout Slot',
        'cms_page' => 'CMS Page',
        'bulk_upload' => 'Bulk Upload',
        'scenario_prompt' => 'Scenario Prompt',
    ];

    protected $fillable = [
        'module',
        'field_key',
        'custom_label',
        'custom_placeholder',
        'guideline_text',
        'is_required_override',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_required_override' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
