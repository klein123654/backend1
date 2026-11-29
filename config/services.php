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

    // Help assistant (Charles): visitors' daily message limit and the
    // site-wide daily number of AI answers before written answers are used.
    'assistant' => [
        'guest_daily_limit' => (int) env('ASSISTANT_GUEST_DAILY_LIMIT', 20),
        'daily_ai_answers' => (int) env('ASSISTANT_DAILY_AI_ANSWERS', 500),
    ],

    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'model' => 'deepseek-flash',
    ],

    // Shared secret for the scheduled GitHub Actions job that triggers
    // availability reminders (Render's free tier has no cron).
    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

    // "Sign in with Google" (OAuth web client ID). Leave empty to hide it.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
