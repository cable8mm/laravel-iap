<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    |
    | Register every product ID you sell, per store, with its product type:
    | "consumable", "non_consumable", or "subscription".
    |
    */

    'products' => [
        'apple' => [
            // 'com.example.coins_100' => 'consumable',
        ],
        'google' => [
            // 'coins_100' => 'consumable',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Apple App Store
    |--------------------------------------------------------------------------
    |
    | "private_key" holds the contents of the .p8 key, not its path.
    |
    */

    'apple' => [
        'bundle_id' => env('IAP_APPLE_BUNDLE_ID'),
        'issuer_id' => env('IAP_APPLE_ISSUER_ID'),
        'key_id' => env('IAP_APPLE_KEY_ID'),
        'private_key' => env('IAP_APPLE_PRIVATE_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Play
    |--------------------------------------------------------------------------
    |
    | "credentials" is the path to the service account JSON file. The Pub/Sub
    | values must match the push subscription that delivers notifications.
    |
    */

    'google' => [
        'package_name' => env('IAP_GOOGLE_PACKAGE_NAME'),
        'credentials' => env('IAP_GOOGLE_CREDENTIALS'),
        'pubsub_audience' => env('IAP_GOOGLE_PUBSUB_AUDIENCE'),
        'pubsub_service_account' => env('IAP_GOOGLE_PUBSUB_SERVICE_ACCOUNT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The purchase route needs middleware that authenticates your customer.
    |
    */

    'routes' => [
        'prefix' => 'iap',
        'purchase_middleware' => ['api', 'auth'],
        'notification_middleware' => ['api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Leave these empty to use the defaults of your application.
    |
    */

    'queue' => [
        'connection' => env('IAP_QUEUE_CONNECTION'),
        'name' => env('IAP_QUEUE'),
    ],

];
