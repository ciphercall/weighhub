<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Image Upload Settings
    |--------------------------------------------------------------------------
    |
    | Camera ingest settings. The Intervention Image driver configuration
    | lives in config/intervention-image.php.
    |
    */

    'convert_to_webp' => env('IMAGE_CONVERT_TO_WEBP', false),

    'max_bytes' => (int) env('IMAGE_MAX_BYTES', 5 * 1024 * 1024),

];
