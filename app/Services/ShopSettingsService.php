<?php

namespace App\Services;

use App\Models\Setting;

class ShopSettingsService
{
    public function configuredValue(string $key): ?string
    {
        $setting = Setting::query()->where('key', $key)->first();

        return ! $setting || $setting->is_pending || $setting->value === null || trim($setting->value) === ''
            ? null
            : $setting->value;
    }

    public function shippingMinor(int $subtotalMinor): ?int
    {
        $flat = $this->configuredValue('shipping_flat_minor');

        if ($flat === null || ! ctype_digit($flat)) {
            return null;
        }

        $freeThreshold = $this->configuredValue('free_shipping_threshold_minor');

        if ($freeThreshold !== null && ctype_digit($freeThreshold) && $subtotalMinor >= (int) $freeThreshold) {
            return 0;
        }

        return (int) $flat;
    }
}
