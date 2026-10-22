<?php
/**
 * Application Constants
 */

define('APP_NAME', 'Communifund Assistance System');
define('APP_VERSION', '1.0.0');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_CLIENT', 'client');

// Request Statuses
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');
define('STATUS_COMPLETED', 'completed');

// SMS Configuration
define('APP_ENV', app_env('APP_ENV', 'local'));
define('APP_DEBUG', filter_var(app_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('TRUSTED_PROXIES', array_values(array_filter(array_map('trim', explode(',', app_env('TRUSTED_PROXIES', ''))))));
define('SMS_ENABLED', filter_var(app_env('SMS_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('SMS_DRIVER', strtolower(app_env('SMS_DRIVER', 'unisms')));
define('SMS_API_KEY', app_env('SMS_API_KEY', ''));
define('SMS_SENDER_NAME', app_env('SMS_SENDER_NAME', 'UnisoftSMS'));
define('SMS_RATE_LIMIT_ATTEMPTS', (int)app_env('SMS_RATE_LIMIT_ATTEMPTS', 3));
define('SMS_RATE_LIMIT_DECAY_MINUTES', (int)app_env('SMS_RATE_LIMIT_DECAY_MINUTES', 10));

// Mail / SMTP Configuration
define('MAIL_MAILER', strtolower((string) app_env('MAIL_MAILER', 'smtp')));
define('MAIL_HOST', (string) app_env('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_PORT', (int) app_env('MAIL_PORT', 465));
define('MAIL_USERNAME', (string) app_env('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', (string) app_env('MAIL_PASSWORD', ''));
define('MAIL_ENCRYPTION', strtolower((string) app_env('MAIL_ENCRYPTION', 'ssl')));
define('MAIL_FROM_ADDRESS', (string) app_env('MAIL_FROM_ADDRESS', ''));
define('MAIL_FROM_NAME', (string) app_env('MAIL_FROM_NAME', 'SSFO'));
