<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    'qiniu' => [
        'access_key' => env('QINIU_ACCESS_KEY'),
        'secret_key' => env('QINIU_SECRET_KEY'),
        'bucket' => env('QINIU_BUCKET'),
        'region' => env('QINIU_REGION', 'z0'),
        'domain' => env('QINIU_DOMAIN'),
        'is_private' => filter_var(env('QINIU_IS_PRIVATE', false), FILTER_VALIDATE_BOOL),
        'image_max_bytes' => (int) env('QINIU_IMAGE_MAX_BYTES', 5 * 1024 * 1024),
        'video_max_bytes' => (int) env('QINIU_VIDEO_MAX_BYTES', 100 * 1024 * 1024),
        'token_ttl' => (int) env('QINIU_TOKEN_TTL', 600),
    ],

];
