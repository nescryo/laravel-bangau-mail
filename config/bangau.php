<?php

return [
    /*
    | The values here are defaults. A `mail.mailers.bangau` entry can override
    | every value, which is useful for applications with multiple mailers.
    */
    'endpoint' => env('BANGAU_ENDPOINT'),
    'api_key' => env('BANGAU_API_KEY'),
    'sender' => env('BANGAU_SENDER'),
    'timeout' => (int) env('BANGAU_TIMEOUT', 15),
    'source' => env('BANGAU_SOURCE', 'LARAVEL_MAIL'),
    'allow_insecure_endpoint' => (bool) env('BANGAU_ALLOW_INSECURE_ENDPOINT', false),

    /*
    | A named mailer, such as `smtp`, used only when the HTTP API cannot accept
    | a message. Set this to null to surface the API error to Laravel instead.
    */
    'fallback_mailer' => env('BANGAU_FALLBACK_MAILER'),
    'fallback_on_failure' => (bool) env('BANGAU_FALLBACK_ON_FAILURE', true),
];
