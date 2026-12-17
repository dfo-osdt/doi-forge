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

    /*
    | Microsoft Entra ID sign-in (design.md §11.1). The tenant ID is both where Entra
    | sends people to sign in and the only tenant DOI Forge accepts: it must be the
    | directory (tenant) GUID, not a domain, as it is compared with the ID token's
    | `tid` claim. Graph is also asked for userType, to recognize guest accounts.
    | The ID token's signature is always checked, so an unknown signing key refuses
    | the sign-in instead of continuing without its claims.
    */
    'microsoft' => [
        'client_id' => env('AZURE_CLIENT_ID'),
        'client_secret' => env('AZURE_CLIENT_SECRET'),
        'redirect' => env('AZURE_REDIRECT_URI', '/auth/entra/callback'),
        'tenant' => env('AZURE_TENANT_ID'),
        'fields' => ['userType'],
        'validate_id_token' => true,
        'allow_guests' => (bool) env('AZURE_ALLOW_GUESTS', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
