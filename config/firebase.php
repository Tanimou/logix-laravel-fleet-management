<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Firebase services including FCM (Firebase Cloud Messaging)
    |
    */

    'fcm' => [
        'enabled' => env('FIREBASE_FCM_ENABLED', true),
        'server_key' => env('FIREBASE_SERVER_KEY'),
        'sender_id' => env('FIREBASE_SENDER_ID'),
        'api_key' => env('FIREBASE_API_KEY','AIzaSyCiJOnq2YIOt1uDfCJBT1JxO-WE3UZEgpo'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN','logix-70b98.firebaseapp.com'),
        'project_id' => env('FIREBASE_PROJECT_ID','logix-70b98'),
        'storage_bucket' => env('FIREBASE_STORAGE_BUCKET','logix-70b98.appspot.com'),
        'messaging_sender_id' => env('FIREBASE_MESSAGING_SENDER_ID','417872080027'),
        'app_id' => env('FIREBASE_APP_ID','1:417872080027:web:3808348a393a90dcd86a3e'),
        'measurement_id' => env('FIREBASE_MEASUREMENT_ID','G-XFPN41GY2N'),
        'vapid_key' => env('FIREBASE_VAPID_KEY', 'BMwdBrFtCNC_uvzLnkKujzlVusboacrh8Y6iXVuASjPFtGqbuTaRtT9OHP8tPNwPnYTMXzoSMsRLVnmtIUNcXqo'), 
        'credentials' => [
            'file' => storage_path('app/' . env('FIREBASE_SERVICE_ACCOUNT_PATH','/firebase/service-account.json')),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    |
    | Configure notification behavior and appearance
    |
    */

    'notifications' => [
        'auto_dismiss_duration' => env('FIREBASE_NOTIFICATION_AUTO_DISMISS', 5000), // milliseconds
        'enable_sound' => env('FIREBASE_NOTIFICATION_SOUND', true),
        'enable_vibration' => env('FIREBASE_NOTIFICATION_VIBRATION', true),
        'max_visible_toasts' => env('FIREBASE_MAX_VISIBLE_TOASTS', 3),
    ],
];
