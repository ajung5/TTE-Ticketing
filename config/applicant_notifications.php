<?php

return [
    'whatsapp_enabled' => env('TTE_APPLICANT_WA_ENABLED', false),
    'ams_whatsapp_enabled' => env('TTE_AMS_WA_ENABLED', false),
    'email_enabled' => env('TTE_APPLICANT_EMAIL_ENABLED', false),
    'fonnte_token' => env('FONNTE_TOKEN'),
    'mailer' => env('TTE_APPLICANT_MAILER', 'smtp'),
    'queue' => 'notifications',
];
