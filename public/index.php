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

// Autoload core classes
spl_autoload_register(function ($class) {
    $paths = [
        SRC_PATH . '/core/' . $class . '.php',
        SRC_PATH . '/models/' . $class . '.php',
        SRC_PATH . '/controllers/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Load configuration
require_once SRC_PATH . '/config/app.php';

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

// Authentication routes
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');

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

// Dispatch the request
$router->dispatch();
