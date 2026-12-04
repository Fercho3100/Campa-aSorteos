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

    // Captcha de la landing (registro y participación). Sin claves = desactivado (dev/tests).
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    // Lectura automática de facturas. 'none' = desactivado; 'tesseract' = local (los datos no salen del servidor).
    'ocr' => [
        'driver' => env('OCR_DRIVER', 'none'),
        'tesseract_binary' => env('TESSERACT_BINARY', 'tesseract'),
        'tesseract_languages' => env('TESSERACT_LANGUAGES', 'spa'),
        'pdftoppm_binary' => env('PDFTOPPM_BINARY', 'pdftoppm'),
    ],

];
