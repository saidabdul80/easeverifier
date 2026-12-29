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

    'paystack' => [
        'paygo_payment_retries_enabled' => env('PAYGO_PAYMENT_RETRIES_ENABLED', true),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'test_public_key' => env('PAYSTACK_TEST_PUBLIC_KEY'),
        'test_secret_key' => env('PAYSTACK_TEST_SECRET_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],

    'nabteb' => [
        'latest_year' => env('NABTEB_LATEST_YEAR', 2026),
        'connect_timeout' => env('NABTEB_CONNECT_TIMEOUT', 60),
        'timeout' => env('NABTEB_TIMEOUT', 60),
    ],

    'naija_result_pins' => [
        'base_url' => env('NAIJA_RESULT_PINS_BASE_URL', 'https://www.naijaresultpins.com/api/v1'),
        'token' => env('NAIJA_RESULT_PINS_TOKEN'),
        'timeout' => env('NAIJA_RESULT_PINS_TIMEOUT', 45),
    ],

    'ash_mirror' => [
        'publisher' => env('ASH_MIRROR_PUBLISHER', 'the AshMirror team'),
        'support_email' => env('ASH_MIRROR_SUPPORT_EMAIL'),
    ],

    'naija_kitchen' => [
        'google_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('NAIJA_KITCHEN_GOOGLE_CLIENT_IDS', ''))))),
        'play_package' => env('NAIJA_KITCHEN_PLAY_PACKAGE', 'ng.naijakitchen.app'),
        'play_credentials' => env('NAIJA_KITCHEN_PLAY_CREDENTIALS'),
        'play_api' => env('NAIJA_KITCHEN_PLAY_API', 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications'),
        // Notifications: the Firebase project in the app's google-services.json, and a key allowed to send in it.
        // Without a key of its own, the Play key above is used.
        'firebase_project' => env('NAIJA_KITCHEN_FIREBASE_PROJECT', 'naijakitchen-5f3fd'),
        'firebase_credentials' => env('NAIJA_KITCHEN_FIREBASE_CREDENTIALS'),
        'fcm_api' => env('NAIJA_KITCHEN_FCM_API', 'https://fcm.googleapis.com/v1/projects'),
        'publisher' => env('NAIJA_KITCHEN_PUBLISHER', 'the Naija Kitchen team'),
        'support_email' => env('NAIJA_KITCHEN_SUPPORT_EMAIL'),
    ],

    'neco_everify' => [
        'base_url' => env('NECO_EVERIFY_BASE_URL', 'https://everify.neco.gov.ng/api_core'),
        'bearer_token' => env('NECO_EVERIFY_BEARER_TOKEN'),
        'timeout' => env('NECO_EVERIFY_TIMEOUT', 20),
    ],

    'waec' => [
        'connect_timeout' => env('WAEC_CONNECT_TIMEOUT', 8),
        'session_timeout' => env('WAEC_SESSION_TIMEOUT', 20),
        'encrypt_timeout' => env('WAEC_ENCRYPT_TIMEOUT', 20),
        'display_timeout' => env('WAEC_DISPLAY_TIMEOUT', 35),
        'instant_base_url' => env('WAEC_INSTANT_BASE_URL', 'https://verify.waeconline.org.ng'),
        'instant_timeout' => env('WAEC_INSTANT_TIMEOUT', 35),
    ],

    // Base64 photos in verification responses are moved to this (private) disk and
    // served as short-lived signed URLs. An empty disk keeps photos inline in the DB.
    'verification_photos' => [
        'disk' => env('VERIFICATION_PHOTOS_DISK', 's3'),
        'prefix' => env('VERIFICATION_PHOTOS_PREFIX', 'verification-photos'),
        'url_ttl_minutes' => (int) env('VERIFICATION_PHOTOS_URL_TTL', 15),
    ],

];
