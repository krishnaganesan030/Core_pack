<?php

return [
    'payment' => [
        'mode' => env('SHESTYLE_PAYMENT_MODE', 'mock'),
        'provider' => env('SHESTYLE_PAYMENT_PROVIDER', 'mock'),
        'live_enabled' => (bool) env('SHESTYLE_PAYMENT_LIVE_ENABLED', false),
        'public_key' => env('SHESTYLE_PAYMENT_PUBLIC_KEY'),
        'secret_key' => env('SHESTYLE_PAYMENT_SECRET_KEY'),
        'webhook_secret' => env('SHESTYLE_PAYMENT_WEBHOOK_SECRET'),
    ],
    'shipping' => [
        'mode' => env('SHESTYLE_SHIPPING_MODE', 'manual'),
        'provider' => env('SHESTYLE_SHIPPING_PROVIDER', 'rules'),
        'default_rate_minor' => (int) env('SHESTYLE_DEMO_SHIPPING_MINOR', 5000),
        'free_threshold_minor' => (int) env('SHESTYLE_DEMO_FREE_SHIPPING_THRESHOLD_MINOR', 150000),
    ],
    'checkout_enabled' => (bool) env('SHESTYLE_CHECKOUT_ENABLED', false),
    'tax' => [
        'mode' => env('SHESTYLE_TAX_MODE', 'unconfigured'),
        'demo_rate_basis_points' => env('SHESTYLE_DEMO_TAX_RATE_BPS'),
    ],
    'invoice' => [
        'legal_name' => env('SHESTYLE_LEGAL_NAME', 'Accessories Private Limited'),
        'address' => env('SHESTYLE_LEGAL_ADDRESS', '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India'),
        'gstin' => env('SHESTYLE_GSTIN', '27AATCM9687K1Z7'),
        'prefix' => env('SHESTYLE_INVOICE_PREFIX', 'INV'),
    ],
    'location' => [
        'provider' => env('SHESTYLE_LOCATION_PROVIDER', 'none'),
        'api_url' => env('SHESTYLE_LOCATION_API_URL'),
        'api_key' => env('SHESTYLE_LOCATION_API_KEY'),
    ],
];
