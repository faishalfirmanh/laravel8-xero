<?php

return [
    'base_url'    => env('GATEWAY_BASE_URL'),
    'client_id'   => env('GATEWAY_CLIENT_ID'),
    'key_request' => env('GATEWAY_KEY_REQUEST'),
    'key_kabar'   => env('GATEWAY_KEY_KABAR'),
    'allowed_ips' => array_filter(array_map('trim', explode(',', env('GATEWAY_ALLOWED_IPS', '')))),
    'va_hours'    => (int) env('GATEWAY_VA_HOURS', 3),
];
