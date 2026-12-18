<?php

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'enabled_methods' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('PAYMENT_ENABLED_METHODS', ''))
    ))),
    'expiry_hours' => (int) env('PAYMENT_EXPIRY_HOURS', 24),
];
