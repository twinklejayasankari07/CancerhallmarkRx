<?php
// ============================================================
// CancerHallmarkRx v2 — Configuration
// ============================================================

return [
    // Database Credentials
    'db' => [
    'host' => 'localhost',
    'name' => 'cancerhallmarkrx',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
    ],

    // Google Gemini API Configuration
    // Set your Gemini API key from Google AI Studio (https://aistudio.google.com/)
    'gemini_api_key' => '',
    
    // Primary model and fallback cascade for maximum reliability
    'primary_model' => 'gemini-3.5-flash',
    'fallback_models' => [
        'gemini-flash-latest',
        'gemini-2.5-flash'
    ],

    // Network & Timeout Settings (prevents browser freezes)
    'connect_timeout' => 6,
    'total_timeout'   => 30,
    'ssl_verify'      => false,

    // High-Precision Offline Oncology Bio-Informatics Engine
    // Automatically generates an in-depth clinical interpretation if Gemini API is unreachable, times out, or at quota limit
    'enable_offline_fallback' => true,

    // App Branding & Meta
    'app_name'    => 'CancerHallmarkRx',
    'app_version' => '2.0 Pro',
    'framework'   => 'Hanahan 2022 Hallmarks Framework',
];
