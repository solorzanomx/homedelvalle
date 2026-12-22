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

    // Avisos en el teléfono (Web Push) de la app /m. Claves VAPID: php artisan push:claves
    'webpush' => [
        'public_key' => env('WEBPUSH_PUBLIC_KEY'),
        'private_key' => env('WEBPUSH_PRIVATE_KEY'),
        'subject' => env('WEBPUSH_SUBJECT', 'mailto:contacto@homedelvalle.mx'),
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

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret' => env('RECAPTCHA_SECRET_KEY'),
        'threshold' => (float) env('RECAPTCHA_THRESHOLD', 0.5),
    ],

    'webhook' => [
        'api_key' => env('WEBHOOK_API_KEY'),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'provider' => env('WHATSAPP_PROVIDER', 'mock'),
        'api_key' => env('WHATSAPP_API_KEY'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    ],

    // Search Console (2026-12-09, docs/funcionalidades/blog-aprendizaje.md): cuenta de servicio con acceso de LECTURA.
    'google_search_console' => [
        'credentials' => env('GSC_CREDENTIALS_PATH'),
        'site' => env('GSC_SITE', 'sc-domain:homedelvalle.mx'),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
    ],

    'perplexity' => [
        'api_key' => env('PERPLEXITY_API_KEY'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        // Imágenes del blog. Vacío = el default de GenerateBlogImagesAction.
        'image_model' => env('OPENAI_IMAGE_MODEL'),
    ],

    'google_ai' => [
        // Fallback a GEMINI_API_KEY: es la misma key de Google AI Studio —
        // una sola variable alimenta clasificación e imágenes.
        'api_key' => env('GOOGLE_AI_STUDIO_KEY', env('GEMINI_API_KEY')),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        // flash-lite-latest: alias que Google mantiene apuntando al lite
        // vigente — sobrevive retiros de versión (gemini-2.0-flash murió con
        // 404 y el clasificador falló en silencio meses). Lite no razona:
        // JSON limpio y barato, ideal para clasificación.
        'model'   => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
    ],

    'n8n' => [
        'carousel_webhook_url' => env('N8N_CAROUSEL_WEBHOOK_URL'),
    ],

    // Videollamadas con Google Meet (2026-12-22): la misma cuenta de servicio con delegación de dominio y el permiso
    // calendar.events; el evento se crea en el calendario del responsable (su correo debe ser de este dominio).
    'google_calendar' => [
        'credentials_path' => env('GOOGLE_CALENDAR_CREDENTIALS', env('GOOGLE_APPLICATION_CREDENTIALS', 'storage/app/google/service-account.json')),
        'dominio' => env('GOOGLE_WORKSPACE_DOMAIN', 'homedelvalle.mx'),
        'activo' => env('GOOGLE_MEET_ACTIVO', true),
    ],

    'google_drive' => [
        'credentials_path'  => env('GOOGLE_APPLICATION_CREDENTIALS', 'storage/app/google/service-account.json'),
        'folder_id'         => env('GOOGLE_DRIVE_FOLDER_ID'),
        'admin_email'       => env('GOOGLE_WORKSPACE_ADMIN_EMAIL'),
        'webhook_secret'    => env('GOOGLE_DRIVE_WEBHOOK_SECRET'),
        // IDs de los templates de Google Docs en Drive
        'template_confidencialidad' => env('GOOGLE_DOCS_TEMPLATE_CONFIDENCIALIDAD'),
    ],

    'google_maps' => [
        'key' => env('GOOGLE_MAPS_KEY'),
    ],

    'blog_ai' => [
        // Tope simple sin decisión de negocio compleja — ajustable por .env
        // sin tocar código (auditoria 2026-07-06).
        'monthly_cap' => env('BLOG_AI_MONTHLY_CAP', 30),
    ],

    // Ficha de Google de Home del Valle (2026-12-06): las reseñas reales viven ahí. Ligas públicas.
    'google_resenas' => [
        'ver' => env('GOOGLE_RESENAS_URL', 'https://g.page/r/Cc54cEQ5QcN6EAI'),
        'dejar' => env('GOOGLE_RESENAS_DEJAR_URL', 'https://g.page/r/Cc54cEQ5QcN6EAI/review'),
    ],

];
