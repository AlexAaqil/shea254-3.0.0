<?php

return [
    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'base_url' => env('PAYSTACK_PAYMENT_URL', 'https://api.paystack.co'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'fallback_rate' => (float) env('FALLBACK_KES_TO_USD_RATE', 0.0077),
    ],

    'mpesa' => [
        'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),
        'consumer_key' => env('MPESA_CONSUMER_KEY'),
        'consumer_secret' => env('MPESA_CONSUMER_SECRET'),
        'shortcode' => env('MPESA_SHORTCODE'),
        'till' => env('MPESA_TILL', env('MPESA_SHORTCODE')),
        'passkey' => env('MPESA_PASSKEY'),
        'callback_url' => env('MPESA_CALLBACK_URL'),
    ],

    'kcb' => [
        'base_url' => env('KCB_BASE_URL'),
        'authorization_url' => env('KCB_AUTHORIZATION_URL'),
        'stkpush_url' => env('KCB_STKPUSH_URL'),
        'callback_url' => env('KCB_CALLBACK_URL'),
        'consumer_key' => env('KCB_CONSUMER_KEY'),
        'consumer_secret' => env('KCB_CONSUMER_SECRET'),
        'shared_short_code' => env('KCB_SHARED_SHORT_CODE'),
        'org_short_code' => env('KCB_ORG_SHORT_CODE'),
        'org_pass_key' => env('KCB_ORG_PASS_KEY'),
    ],
];
