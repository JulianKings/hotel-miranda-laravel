<?php

/*
 * Sanctum only issues API tokens here, to staff signing in to the dashboard (POST /api/login). The dashboard sends
 * them as "Authorization: Bearer <token>". Nothing uses Sanctum's cookie (SPA) mode, so no session guard is tried:
 * a guest signed in to the hotel site gets no access to the API.
 */
return [

    'stateful' => [],

    'guard' => [],

    // Minutes a dashboard token lasts, like the old API's two-hour JWT. The dashboard signs in again after that.
    'expiration' => (int) env('DASHBOARD_TOKEN_MINUTES', 120),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

];
