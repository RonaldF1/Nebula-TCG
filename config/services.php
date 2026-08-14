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
    | fingir un pago exitoso (ver app/Services/Payments).
    |
    */

    'stripe' => [
        // Clave publicable: no es secreta, pero no se usa desde este
        // backend (solo haría falta si se integrara Stripe.js en el
        // navegador, que este proyecto no hace).
        'key' => env('STRIPE_KEY'),
        // Clave secreta: autentica cada llamada a la API de Stripe.
        'secret' => env('STRIPE_SECRET'),
        // Firma del webhook (la generan el Stripe CLI o el dashboard).
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        // "sandbox" | "live" — este proyecto solo debe usar "sandbox".
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
    ],

];
