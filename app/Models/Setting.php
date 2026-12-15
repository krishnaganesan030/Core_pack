<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'is_pending'];

    protected function casts(): array
    {
        return ['is_pending' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget('site_branding_payload');
            Cache::forget('site_payment_info_payload');
            Cache::forget('site_shipping_methods_payload');
            Cache::forget('site_footer_payload');
            Cache::forget('site_header_payload');
            Cache::forget('site_home_payload');
            Cache::forget('site_design_settings_payload');
            Mail::purge('smtp');
        });
        static::deleted(function (): void {
            Cache::forget('site_branding_payload');
            Cache::forget('site_payment_info_payload');
            Cache::forget('site_shipping_methods_payload');
            Cache::forget('site_footer_payload');
            Cache::forget('site_header_payload');
            Cache::forget('site_home_payload');
            Cache::forget('site_design_settings_payload');
            Mail::purge('smtp');
        });
    }
}
