<?php

/*
 * The dashboard (a separate front end) calls /api/* from its own domain. It sends its token in the Authorization
 * header, never cookies, so credentials stay off. DASHBOARD_ORIGINS narrows who may call it: a comma-separated list
 * such as "https://dashboard.example.com"; empty or unset allows any origin.
 */
return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('DASHBOARD_ORIGINS'))))) ?: ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
