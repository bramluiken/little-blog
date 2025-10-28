<?php

/**
 * Router Class
 *
 * Simple routing system for handling HTTP requests
 */
class Router {
    private $routes = [];
    private $basePath;

    public function __construct($basePath = '') {
        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * Add a GET route
     */
    public function get($path, $callback) {
        $this->addRoute('GET', $path, $callback);
    }

    /**
     * Add a POST route
     */
    public function post($path, $callback) {
        $this->addRoute('POST', $path, $callback);
    }

    /**
     * Add a PUT route
     */
    public function put($path, $callback) {
        $this->addRoute('PUT', $path, $callback);
    }

    /**
     * Add a DELETE route
     */
    public function delete($path, $callback) {
        $this->addRoute('DELETE', $path, $callback);
    }

    /**
     * Add any method route
     */
    public function any($path, $callback) {
        $this->addRoute('*', $path, $callback);
    }

    /**
     * Internal method to add a route
     */
    private function addRoute($method, $path, $callback) {
        $path = $this->basePath . '/' . trim($path, '/');
        $path = $path ?: '/';

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'callback' => $callback,
            'pattern' => $this->pathToRegex($path)
        ];
    }

    /**
     * Convert a path to a regex pattern
     * Supports parameters like /blurts/{id}
     */
    private function pathToRegex($path) {
        // Escape forward slashes
        $pattern = preg_replace('/\//', '\\/', $path);

        // Convert {param} to named capture groups (also escape the / in the character class)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^\\/]+)', $pattern);

        return '/^' . $pattern . '$/';
    }

    /**
     * Dispatch the request to the appropriate route
     */
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Handle PUT and DELETE via _method parameter
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        foreach ($this->routes as $route) {
            // Check if method matches (or route accepts any method)
            if ($route['method'] !== '*' && $route['method'] !== $method) {
                continue;
            }

            // Check if path matches
            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract parameters from URL
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Call the callback with parameters
                return $this->executeCallback($route['callback'], $params);
            }
        }

        // No route found - 404
        $this->notFound();
    }

    /**
     * Execute the route callback
     */
    private function executeCallback($callback, $params) {
        if (is_callable($callback)) {
            return call_user_func_array($callback, [$params]);
        }

        // If callback is "Controller@method" format
        if (is_string($callback) && strpos($callback, '@') !== false) {
            list($controller, $method) = explode('@', $callback);

            $controllerFile = __DIR__ . '/../controllers/' . $controller . '.php';

            if (!file_exists($controllerFile)) {
                throw new RouterException("Controller not found: $controller");
            }

            require_once $controllerFile;

            if (!class_exists($controller)) {
                throw new RouterException("Controller class not found: $controller");
            }

            $controllerInstance = new $controller();

            if (!method_exists($controllerInstance, $method)) {
                throw new RouterException("Method not found: $controller::$method");
            }

            return call_user_func_array([$controllerInstance, $method], [$params]);
        }

        throw new RouterException("Invalid callback");
    }

    /**
     * Handle 404 Not Found
     */
    private function notFound() {
        http_response_code(404);
        echo json_encode([
            'error' => 'Not Found',
            'message' => 'The requested resource was not found'
        ]);
        exit;
    }

    /**
     * Get current URI
     */
    public static function getCurrentUri() {
        return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    }

    /**
     * Redirect to a URL
     */
    public static function redirect($url, $statusCode = 302) {
        header('Location: ' . $url, true, $statusCode);
        exit;
    }
}
