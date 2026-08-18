<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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
    | Pasarelas de pago del checkout (Nebula TCG)
    |--------------------------------------------------------------------------
    |
    | SIEMPRE en modo de prueba/sandbox para este proyecto universitario.
    | Sin estas credenciales configuradas en .env, StripePaymentService /
    | PayPalPaymentService lanzan GatewayNoConfiguradoException en vez de
    | fingir un pago exitoso.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),

        // Este proyecto debe usar sandbox para las pruebas.
        'mode' => env('PAYPAL_MODE', 'sandbox'),

        // Se utilizará después para validar webhooks de PayPal.
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),

        /*
         * Nebula almacena y muestra precios en colones (CRC),
         * pero PayPal no acepta CRC mediante Orders API.
         * Por eso solamente para PayPal convertimos CRC -> USD.
         */
        'currency' => env('PAYPAL_CURRENCY', 'USD'),

        /*
         * Tipo de cambio fijo para el entorno de prueba.
         * Ejemplo: ₡500 = $1 USD.
         */
        'crc_per_usd' => env('PAYPAL_CRC_PER_USD', 500),
    ],

];