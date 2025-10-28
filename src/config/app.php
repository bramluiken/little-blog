<?php
/**
 * Application Configuration
 *
 * General application settings
 */

// Timezone
date_default_timezone_set('UTC');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);

// Application settings
define('APP_NAME', 'Little Blog');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost');
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// Internationalization settings
define('DEFAULT_LOCALE', 'en');
define('AVAILABLE_LOCALES', ['en', 'nl']);
define('LOCALE_NAMES', [
    'en' => 'English',
    'nl' => 'Nederlands'
]);

// Error reporting based on environment
if (APP_ENV === 'production') {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/logs/error.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
