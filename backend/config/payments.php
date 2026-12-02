<?php

/*
 * Online payments (KHQR + cards) through ABA PayWay.
 * Docs: https://developer.payway.com.kh/  Sandbox keys: https://sandbox.payway.com.kh/register-sandbox/
 *
 * PayWay is used when PAYWAY_MERCHANT_ID and PAYWAY_API_KEY are set. Otherwise, with PAYMENT_TEST_MODE=true
 * on a local (APP_ENV=local) server, a clearly labelled TEST provider lets you demo the whole flow:
 * no money moves and test payments are marked "TEST" everywhere.
 */
return [
    'payway' => [
        'merchant_id' => env('PAYWAY_MERCHANT_ID'),
        'api_key' => env('PAYWAY_API_KEY'),
        'base_url' => rtrim(env('PAYWAY_BASE_URL', 'https://checkout-sandbox.payway.com.kh'), '/'),
        // Key used to verify the X-PayWay-HMAC-SHA512 header on callbacks (defaults to the API key).
        'callback_secret' => env('PAYWAY_CALLBACK_SECRET'),
        'qr_template' => env('PAYWAY_QR_TEMPLATE', 'template3_color'),
        'view_type' => env('PAYWAY_VIEW_TYPE', 'hosted_view'),
        'timeout' => 15,
    ],

    'test_mode' => (bool) env('PAYMENT_TEST_MODE', false),

    // Public base URL PayWay can reach for callbacks (e.g. an ngrok URL while developing). Defaults to APP_URL.
    'public_url' => rtrim(env('PAYMENT_PUBLIC_URL', env('APP_URL', 'http://localhost')), '/'),

    // How long a KHQR code / card checkout stays valid, and how long an unpaid order holds its stock.
    'session_minutes' => (int) env('PAYMENT_SESSION_MINUTES', 10),
    'unpaid_order_minutes' => (int) env('PAYMENT_UNPAID_ORDER_MINUTES', 30),
];
