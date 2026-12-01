<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nominatim (OpenStreetMap) reverse geocoding
    |--------------------------------------------------------------------------
    |
    | Turns the lat/long a phone stamps on a visit into an address line. OSM,
    | not Google: no key, no billing account, nothing secret to leak. Its
    | usage policy wants a User-Agent that identifies us and at most one
    | request a second — both enforced in NominatimReverseGeocoder.
    |
    | Set NOMINATIM_ENABLED=false on a closed network and the panel falls
    | back to showing coordinates, which is what it did before.
    |
    */

    'nominatim' => [
        'enabled' => env('NOMINATIM_ENABLED', true),
        'endpoint' => env('NOMINATIM_ENDPOINT', 'https://nominatim.openstreetmap.org/reverse'),
        // Nominatim bans traffic it cannot identify. An address they can
        // reach us on is what their policy asks for.
        'user_agent' => env('NOMINATIM_USER_AGENT', 'PrishaPharmaCRM/1.0 (admin@gmail.com)'),
        'timeout' => (int) env('NOMINATIM_TIMEOUT', 8),
        // An address does not move. Ninety days is a compromise with OSM
        // correcting a road name, not with the shop relocating.
        'cache_days' => (int) env('NOMINATIM_CACHE_DAYS', 90),
    ],

];
