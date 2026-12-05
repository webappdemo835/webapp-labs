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

    // ล็อกอินด้วย Google (Laravel Socialite) — ค่าจริงอยู่ใน .env เท่านั้น (client secret ห้าม commit)
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', 'http://127.0.0.1:8000/auth/google/callback'),
    ],

    // ai-service (Python) — ค่าจริงอยู่ใน .env เท่านั้น: AI_SERVICE_URL, AI_SERVICE_KEY (คีย์ห้าม commit; ห้ามใช้ชื่อ VITE_*)
    'ai' => [
        'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8100'),
        'key' => env('AI_SERVICE_KEY'),
        'provider' => env('AI_PROVIDER', 'tinynb'),   // tinynb = ai-service ของเรา, http = [เสริม] OpenAICompatProvider (ทดสอบกับ upstream จำลองเท่านั้น)
        'http' => [
            'base_url' => env('AI_HTTP_BASE_URL'),
            'key' => env('AI_HTTP_KEY'),
            'model' => env('AI_HTTP_MODEL', 'demo-model'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
