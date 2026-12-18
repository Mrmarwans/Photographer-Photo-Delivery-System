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

    /*
    |--------------------------------------------------------------------------
    | Google Drive Configuration
    |--------------------------------------------------------------------------
    |
    | Tamil: Google Drive-உடன் connect ஆக தேவையான credentials
    | 
    | These credentials are obtained from Google Cloud Console:
    | 1. Go to: https://console.cloud.google.com/
    | 2. Create a new project (or select existing)
    | 3. Enable "Google Drive API"
    | 4. Create OAuth 2.0 credentials (Web application)
    | 5. Add redirect URI: {YOUR_APP_URL}/api/photographer/google-drive/callback
    | 6. Copy Client ID and Client Secret to .env file
    |
    */
    'google' => [
        'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_DRIVE_REDIRECT_URI'),
        
        // OAuth 2.0 scopes (permissions we're requesting)
        // Tamil: நாம் கேட்கும் permissions
        'scopes' => [
            'https://www.googleapis.com/auth/drive.file', // Create and manage files created by this app
        ],
    ],

];
