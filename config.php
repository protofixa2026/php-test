<?php
/**
 * Application configuration loaded from .env
 */

require_once __DIR__ . '/env.php';

loadEnvFile(__DIR__ . '/.env');

return [
    'db' => [
        'host' => env('DB_HOST'),
        'port' => env('DB_PORT'),
        'name' => env('DB_NAME'),
        'user' => env('DB_USER'),
        'password' => env('DB_PASSWORD'),
    ],

    'session_name' => env('SESSION_NAME', 'otc_auth_session'),
    'session_lifetime' => envInt('SESSION_LIFETIME', 28800),

    'otp_length' => envInt('OTP_LENGTH', 6),
    'otp_expiry_minutes' => envInt('OTP_EXPIRY_MINUTES', 10),
    'otp_max_attempts' => envInt('OTP_MAX_ATTEMPTS', 5),
    'otp_resend_seconds' => envInt('OTP_RESEND_SECONDS', 60),
    'otp_max_per_hour' => envInt('OTP_MAX_PER_HOUR', 5),

    'smtp' => [
        'host' => env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => envInt('SMTP_PORT', 587),
        'encryption' => env('SMTP_ENCRYPTION', 'tls'),
        'username' => env('SMTP_USERNAME', ''),
        'password' => env('SMTP_PASSWORD', ''),
        'from_email' => env('SMTP_FROM_EMAIL', env('SMTP_USERNAME', '')),
        'from_name' => env('SMTP_FROM_NAME', 'OTC Arbitrage Manager'),
        'timeout' => envInt('SMTP_TIMEOUT', 30),
        'ses_configuration_set' => env('SES_CONFIGURATION_SET', ''),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
        'verify_url' => env('RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify'),
    ],
];
