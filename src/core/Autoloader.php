<?php

/**
 * Autoloader
 *
 * Simple namespace-aware autoloader for the application
 */
class Autoloader {
    private static $namespaces = [];

    /**
     * Register the autoloader
     */
    public static function register() {
        spl_autoload_register([self::class, 'load']);
    }

    /**
     * Add a namespace mapping
     *
     * @param string $namespace The namespace prefix
     * @param string $basePath The base directory for the namespace
     */
    public static function addNamespace($namespace, $basePath) {
        $namespace = trim($namespace, '\\') . '\\';
        $basePath = rtrim($basePath, '/') . '/';
        self::$namespaces[$namespace] = $basePath;
    }

    /**
     * Load a class file
     *
     * @param string $class The fully-qualified class name
     */
    public static function load($class) {
        // Try namespace-aware loading first
        if (self::loadNamespaced($class)) {
            return;
        }

        // Fallback to legacy non-namespaced loading
        self::loadLegacy($class);
    }

    /**
     * Load a namespaced class
     */
    private static function loadNamespaced($class) {
        foreach (self::$namespaces as $namespace => $basePath) {
            if (strpos($class, $namespace) === 0) {
                $relativeClass = substr($class, strlen($namespace));
                $file = $basePath . str_replace('\\', '/', $relativeClass) . '.php';

                if (file_exists($file)) {
                    require_once $file;
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Load legacy non-namespaced classes
     */
    private static function loadLegacy($class) {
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
    }
}
