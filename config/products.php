<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Server Product Image Import Root Directory
    |--------------------------------------------------------------------------
    |
    | When importing products via Excel, product image columns (image_1 to image_5)
    | specify relative paths. The importer resolves these paths inside this
    | server-based directory.
    |
    | Example: /var/www/shestyle/storage/product-images
    |
    */
    'import_image_root' => env('PRODUCT_IMPORT_IMAGE_ROOT'),

    /*
    |--------------------------------------------------------------------------
    | Target Storage Disk and Directory for Migrated Product Images
    |--------------------------------------------------------------------------
    |
    | Once validated, original images are safely copied into the application's
    | public filesystem disk, making them accessible to the storefront and admin.
    |
    */
    'import_disk' => env('PRODUCT_IMPORT_DISK', 'public'),

    'import_image_directory' => 'products',

    /*
    |--------------------------------------------------------------------------
    | Validation Constraints
    |--------------------------------------------------------------------------
    */
    'allowed_image_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],

    'max_image_size_kb' => (int) env('PRODUCT_IMPORT_MAX_IMAGE_KB', 10240), // 10MB
];
