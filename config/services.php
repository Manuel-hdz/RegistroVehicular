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

    // Directorio desde Microsoft 365 (app registrada en Entra con permiso de aplicación User.Read.All).
    // Cliente OAuth de Tailscale con alcance de solo lectura de equipos (Devices: Core, Read).
    'tailscale' => [
        'api_key' => env('TAILSCALE_API_KEY'),
        'client_id' => env('TAILSCALE_OAUTH_CLIENT_ID'),
        'client_secret' => env('TAILSCALE_OAUTH_CLIENT_SECRET'),
        'tailnet' => env('TAILSCALE_TAILNET', '-'),
    ],

    // Asistente de ayuda del botón "?" (API de Gemini, nivel gratuito).
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'microsoft_graph' => [
        'tenant_id' => env('MS_GRAPH_TENANT_ID'),
        'client_id' => env('MS_GRAPH_CLIENT_ID'),
        'client_secret' => env('MS_GRAPH_CLIENT_SECRET'),
    ],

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

    // Correos (separados por coma) que reciben el aviso semanal de pendientes de seguridad vencidos.
    'safety' => [
        'notice_to' => env('SAFETY_NOTICE_TO'),
    ],

];
