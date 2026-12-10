<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
|
| Published to narrow the framework default, which allows `api/*` from any
| origin. That default was harmless while the only clients were the two
| Flutter apps: a native app is not an origin and CORS never applied to it.
| The MR app now also ships as a web build served from its own host, which
| makes the browser the client and this file load-bearing.
|
| Why narrow it at all, given the API authenticates with a bearer token and
| not a cookie: with `supports_credentials` false a wildcard leaks nothing on
| its own, because a browser will not attach anyone's session to a
| cross-origin call. It still lets any page on the internet probe the API's
| shape and read error envelopes from a visitor's network position. An
| allowlist costs one env var and removes that.
|
| Set CORS_ALLOWED_ORIGINS to the exact origin the MR web build is served
| from — scheme and host, no trailing slash, comma-separated for more than
| one. The origins MUST be https: iOS Safari refuses the geolocation that
| attendance check-in depends on over plain http.
|
|   CORS_ALLOWED_ORIGINS=https://mr.prishapharma.in
|
*/

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')),
)));

return [

    // Unchanged from the framework default. The Filament panel is served from
    // this same host, so it is same-origin and CORS never enters into it.
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Falls back to the wildcard only when the env var is unset, so a local
    // `flutter run -d chrome` against `php artisan serve` works with no setup
    // on a developer machine. Production must set the var; an empty allowlist
    // in production would block the app outright, which is why the fallback
    // exists rather than defaulting to an empty array.
    'allowed_origins' => $origins ?: ['*'],

    'allowed_origins_patterns' => [],

    // Authorization and Content-Type are what Dio sends; '*' covers both and
    // anything a later endpoint adds.
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    // Cache the preflight for a day. Every API call from the web build is
    // cross-origin and would otherwise pay an extra OPTIONS round trip — on a
    // field connection that is the difference the rep actually feels.
    'max_age' => 86400,

    // False, and it must stay false. The API is bearer-token only
    // (TokenStore in the Flutter client); no cookie is involved, and turning
    // this on is also what makes a wildcard origin illegal per spec.
    'supports_credentials' => false,

];
