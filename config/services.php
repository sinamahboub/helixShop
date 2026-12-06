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
    | ZarinPal (API v4)
    |--------------------------------------------------------------------------
    |
    | Amounts are stored in the database in Toman (integer); the gateway
    | takes Rials, so PaymentService converts (x10) at this boundary only.
    | The API host is not yet confirmed against the official docs
    | (payment.zarinpal.com vs api.zarinpal.com) — see task 79. The base
    | URL lives in env so switching hosts is a config change, not code.
    |
    */

    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        'sandbox' => env('ZARINPAL_SANDBOX', false),
        'base_url' => env('ZARINPAL_BASE_URL', 'https://payment.zarinpal.com/pg/v4'),
        'start_pay_base' => env('ZARINPAL_START_PAY_BASE', 'https://payment.zarinpal.com/pg/StartPay'),
        'sandbox_base_url' => env('ZARINPAL_SANDBOX_BASE_URL', 'https://sandbox.zarinpal.com/pg/v4'),
        'sandbox_start_pay_base' => env('ZARINPAL_SANDBOX_START_PAY_BASE', 'https://sandbox.zarinpal.com/pg/StartPay'),
    ],

];
