<?php

return [
    'base_url'    => env('GATEWAY_BASE_URL'),
    'client_id'   => env('GATEWAY_CLIENT_ID'),
    'key_request' => env('GATEWAY_KEY_REQUEST'),
    'key_kabar'   => env('GATEWAY_KEY_KABAR'),
    'allowed_ips' => array_filter(array_map('trim', explode(',', env('GATEWAY_ALLOWED_IPS', '')))),
    'va_hours'    => (int) env('GATEWAY_VA_HOURS', 3),

    'fee' => [
        'ditanggung_jamaah' => filter_var(env('GATEWAY_FEE_DITANGGUNG_JAMAAH', true), FILTER_VALIDATE_BOOLEAN),
        'coa_pendapatan' => env('GATEWAY_FEE_COA_PENDAPATAN'),
        'coa_beban' => env('GATEWAY_FEE_COA_BEBAN'),
    ],

    'bank_akun' => [
        'BCA' => 25,
        'BNI' => 23,
        'MANDIRI' => 21,
    ],

    'coa_paket_umroh' => env('GATEWAY_COA_PAKET_UMROH'),
    'user_sistem_id' => env('GATEWAY_USER_SISTEM_ID'),
];
