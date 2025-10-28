<?php
/**
 * Little Blog - Main Entry Point
 *
 * Handles all incoming requests and routes them appropriately
 */

// Error reporting (adjust for production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define paths
define('BASE_PATH', dirname(__DIR__));
define('SRC_PATH', BASE_PATH . '/src');

// Load the autoloader
require_once SRC_PATH . '/core/Autoloader.php';
Autoloader::register();

// Load environment variables
EnvLoader::load(BASE_PATH . '/.env');

// Optional: Add namespace mappings for future use
// Autoloader::addNamespace('App\\Core', SRC_PATH . '/core');
// Autoloader::addNamespace('App\\Models', SRC_PATH . '/models');
// Autoloader::addNamespace('App\\Controllers', SRC_PATH . '/controllers');

// Load configuration
require_once SRC_PATH . '/config/app.php';

// Load helper functions
require_once SRC_PATH . '/helpers.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize language detection
if (!isset($_SESSION['locale'])) {
    // Try to detect from user/guest preference in database
    if (isset($_SESSION['user_id'])) {
        try {
            $db = Database::getInstance();
            $user = $db->queryOne("SELECT language FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);
            if ($user && isset($user['language'])) {
                $_SESSION['locale'] = $user['language'];
            }
        } catch (Exception $e) {
            error_log("Failed to load user language: " . $e->getMessage());
        }
    } elseif (isset($_SESSION['guest_id'])) {
        try {
            $db = Database::getInstance();
            $guest = $db->queryOne("SELECT language FROM guests WHERE id = :id", ['id' => $_SESSION['guest_id']]);
            if ($guest && isset($guest['language'])) {
                $_SESSION['locale'] = $guest['language'];
            }
        } catch (Exception $e) {
            error_log("Failed to load guest language: " . $e->getMessage());
        }
    }

    // Fallback to browser language if not set
    if (!isset($_SESSION['locale']) && isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
        $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
        if (in_array($browserLang, AVAILABLE_LOCALES)) {
            $_SESSION['locale'] = $browserLang;
        }
    }

    // Final fallback to default
    if (!isset($_SESSION['locale'])) {
        $_SESSION['locale'] = DEFAULT_LOCALE;
    }
}

// Initialize router
$router = new Router();

// ===== Define Routes =====

// Home / Feed
$router->get('/', 'BlurtController@index');
$router->get('', 'BlurtController@index');

// Admin authentication routes (device-based, email verification)
$router->get('/admin/auth', 'AuthController@showAdminAuth');
$router->post('/admin/authenticate', 'AuthController@authenticateAdmin');
$router->get('/admin/verify', 'AuthController@verifyAdmin');
$router->get('/logout', 'AuthController@logout');

// Admin management routes
$router->get('/admin/manage', 'AdminController@showManagement');
$router->get('/admin/create', 'AdminController@showCreateAdmin');
$router->post('/admin/create', 'AdminController@createAdmin');
$router->get('/admin/devices', 'AdminController@showDevices');
$router->post('/admin/revoke/:id', 'AdminController@revokeAdmin');
$router->post('/admin/delete/:id', 'AdminController@deleteAdmin');
$router->post('/admin/devices/revoke/:id', 'AdminController@revokeDevice');

// Installer routes (first-time setup)
$router->get('/install', 'InstallerController@showInstaller');
$router->post('/install', 'InstallerController@install');
$router->get('/api/install/status', 'InstallerController@checkStatus');

// Language routes
$router->post('/set-language', 'LanguageController@setLanguage');

// Blurt routes
$router->get('/blurts/create', 'BlurtController@create');
$router->post('/blurts', 'BlurtController@store');
$router->get('/blurts/{id}', 'BlurtController@show');
$router->get('/blurts/{id}/edit', 'BlurtController@edit');
$router->post('/blurts/{id}', 'BlurtController@update'); // Handles PUT via _method
$router->post('/blurts/{id}/delete', 'BlurtController@destroy'); // Handles DELETE via _method

// Guest authentication routes
$router->get('/guest/auth', 'GuestController@showAuth');
$router->post('/guest/authenticate', 'GuestController@authenticate');
$router->get('/guest/verify', 'GuestController@verifyEmail');

// Message routes
$router->get('/messages', 'MessageController@inbox');
$router->get('/messages/compose', 'MessageController@composeForm');
$router->get('/messages/view', 'MessageController@guestView');
$router->get('/messages/{guestId}', 'MessageController@conversation');
$router->post('/messages/send', 'MessageController@sendFromAdmin');

// API routes for replies
$router->get('/api/replies', 'ReplyController@index');
$router->post('/api/replies', 'ReplyController@store');
$router->put('/api/replies/{id}', 'ReplyController@update');
$router->delete('/api/replies/{id}', 'ReplyController@destroy');

// API routes for messages
$router->post('/api/messages/send', 'MessageController@sendFromGuest');

// Handle API routes via direct PHP files (for seamless auth)
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/api/guest/check') {
    require SRC_PATH . '/api/guest-check.php';
    exit;
}

if ($uri === '/api/replies/seamless') {
    require SRC_PATH . '/api/replies-seamless.php';
    exit;
}

if ($uri === '/api/messages/send-seamless') {
    require SRC_PATH . '/api/messages-seamless.php';
    exit;
}

// Dispatch the request with error handling
try {
    $router->dispatch();
} catch (DatabaseException $e) {
    error_log("Database Error: " . $e->getMessage());
    http_response_code(500);
    if (APP_ENV === 'development') {
        echo "<h1>Database Error</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    } else {
        echo "<h1>500 - Server Error</h1><p>We're experiencing technical difficulties. Please try again later.</p>";
    }
} catch (RouterException $e) {
    error_log("Router Error: " . $e->getMessage());
    http_response_code(500);
    if (APP_ENV === 'development') {
        echo "<h1>Routing Error</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    } else {
        echo "<h1>500 - Server Error</h1><p>We're experiencing technical difficulties. Please try again later.</p>";
    }
} catch (Exception $e) {
    error_log("Unexpected Error: " . $e->getMessage());
    http_response_code(500);
    if (APP_ENV === 'development') {
        echo "<h1>Error</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } else {
        echo "<h1>500 - Server Error</h1><p>We're experiencing technical difficulties. Please try again later.</p>";
    }
}
