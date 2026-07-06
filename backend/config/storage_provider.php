<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage Provider Driver
    |--------------------------------------------------------------------------
    |
    | Which Domain\Contracts\StorageProvider implementation to bind in
    | App\Providers\AIServiceProvider. Supported out of the box: "supabase"
    | (Laravel's "supabase" filesystem disk, S3-compatible). Future drivers
    | (local, s3, r2) plug in the same way.
    |
    */

    'driver' => env('STORAGE_PROVIDER_DRIVER', 'supabase'),

];
