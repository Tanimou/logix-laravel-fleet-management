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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    
    'google' => [
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY', 'AIzaSyCMMxOLGnjNYILlKs7tIJxUowQdufEND4g'),
    ],

    'brevo' => [
        'key' => env('BREVO_API_KEY'),
    ],
    'wave' => [
        'url' => env('WAVE_API_URL','https://api.wave.com'),
    ],
    'rest_endpoint' => [
        'url' => env('REST_ENDPOINT_URL', 'https://logix-dev.x-re-africa.com/api'),
    ],
    'fleeti' => [
        'track_url' => env('FLEETI_TRACK_URL', 'https://api.fleeti.co/v1/Asset/Search'),
    ],
    'okontrol' => [
        'api_url' => env('OKONTROL_API_URL', 'http://13.245.46.90/webservice'),
    ], 
    'optimum' => [
        'token_url' => env('OPTIMUM_TOKEN_URL','https://identityserver-preprod.optimum-automotive.com/connect/token'),
        'api_url' => env('OPTIMUM_API_URL','https://apicore-preprod.optimum-automotive.com/'),
    ],
    'tracksafe' => [
        'api_url' => env('TRACKSAFE_API_URL', "https://8.219.215.106"),
    ],
    'yango' => [
        'api_url' => env('YANGO_API_URL', 'https://fleet-api.taxi.yandex.net/v2/parks/orders/list'),
    ],

];
