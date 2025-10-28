<?php

/**
 * Helper Functions
 *
 * Common utility functions for the application
 */

/**
 * Get an environment variable
 *
 * @param string $key Variable name
 * @param mixed $default Default value if not found
 * @return mixed
 */
function env($key, $default = null) {
    return EnvLoader::get($key, $default);
}

/**
 * Get a configuration value using dot notation
 *
 * @param string $key Config key (e.g., 'app.name')
 * @param mixed $default Default value if not found
 * @return mixed
 */
function config($key, $default = null) {
    // Simple implementation for now - can be enhanced later
    $keys = explode('.', $key);

    // Map first segment to constant or value
    switch ($keys[0]) {
        case 'app':
            if (isset($keys[1])) {
                switch ($keys[1]) {
                    case 'name':
                        return defined('APP_NAME') ? APP_NAME : $default;
                    case 'url':
                        return defined('APP_URL') ? APP_URL : $default;
                    case 'env':
                        return defined('APP_ENV') ? APP_ENV : $default;
                }
            }
            break;
    }

    return $default;
}

/**
 * Redirect to a URL
 *
 * @param string $url Destination URL
 * @param int $statusCode HTTP status code (default: 302)
 */
function redirect($url, $statusCode = 302) {
    Router::redirect($url, $statusCode);
}

/**
 * Get the current URI
 *
 * @return string
 */
function current_uri() {
    return Router::getCurrentUri();
}

/**
 * Escape HTML output
 *
 * @param string $string String to escape
 * @return string
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Dump and die (for debugging)
 *
 * @param mixed ...$vars Variables to dump
 */
function dd(...$vars) {
    echo '<pre>';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
    die();
}

/**
 * Simple dump (for debugging)
 *
 * @param mixed ...$vars Variables to dump
 */
function dump(...$vars) {
    echo '<pre>';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
}

/**
 * Check if the application is in development mode
 *
 * @return bool
 */
function is_dev() {
    return config('app.env') === 'development';
}

/**
 * Check if the application is in production mode
 *
 * @return bool
 */
function is_production() {
    return config('app.env') === 'production';
}
