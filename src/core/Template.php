<?php

/**
 * Template Class
 *
 * Customizable template engine for rendering views
 */
class Template {
    private $viewsPath;
    private $themePath;
    private $currentTheme;
    private $data = [];
    private $layout = null;

    public function __construct() {
        $this->viewsPath = __DIR__ . '/../views';
        $this->loadActiveTheme();
    }

    /**
     * Load the active theme from database
     */
    private function loadActiveTheme() {
        try {
            $db = Database::getInstance();
            $theme = $db->queryOne("SELECT * FROM themes WHERE active = TRUE LIMIT 1");

            if ($theme) {
                $this->currentTheme = $theme['name'];
                $this->themePath = __DIR__ . '/../../themes/' . $theme['name'];
            } else {
                $this->currentTheme = 'default';
                $this->themePath = __DIR__ . '/../../themes/default';
            }
        } catch (Exception $e) {
            // Fallback to default theme if database query fails
            $this->currentTheme = 'default';
            $this->themePath = __DIR__ . '/../../themes/default';
        }
    }

    /**
     * Set the layout template
     */
    public function setLayout($layout) {
        $this->layout = $layout;
        return $this;
    }

    /**
     * Set data for the template
     */
    public function with($key, $value = null) {
        if (is_array($key)) {
            $this->data = array_merge($this->data, $key);
        } else {
            $this->data[$key] = $value;
        }
        return $this;
    }

    /**
     * Render a view
     */
    public function render($view, $data = []) {
        $this->data = array_merge($this->data, $data);

        // Get the view content
        $content = $this->renderView($view);

        // If layout is set, wrap content in layout
        if ($this->layout) {
            $this->data['content'] = $content;
            $content = $this->renderView('layouts/' . $this->layout);
        }

        return $content;
    }

    /**
     * Render a view file
     */
    private function renderView($view) {
        // Check if theme has an override for this view
        $themeViewPath = $this->themePath . '/templates/' . $view . '.php';
        $defaultViewPath = $this->viewsPath . '/' . $view . '.php';

        $viewPath = file_exists($themeViewPath) ? $themeViewPath : $defaultViewPath;

        if (!file_exists($viewPath)) {
            throw new Exception("View not found: $view");
        }

        // Extract data to variables
        extract($this->data);

        // Start output buffering
        ob_start();

        // Include the view file
        include $viewPath;

        // Get the content and clean the buffer
        return ob_get_clean();
    }

    /**
     * Render a partial view
     */
    public function partial($partial, $data = []) {
        $partialData = array_merge($this->data, $data);

        // Check theme override
        $themePartialPath = $this->themePath . '/templates/partials/' . $partial . '.php';
        $defaultPartialPath = $this->viewsPath . '/partials/' . $partial . '.php';

        $partialPath = file_exists($themePartialPath) ? $themePartialPath : $defaultPartialPath;

        if (!file_exists($partialPath)) {
            throw new Exception("Partial not found: $partial");
        }

        extract($partialData);
        include $partialPath;
    }

    /**
     * Escape HTML output
     */
    public function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Alias for escape
     */
    public function e($string) {
        return $this->escape($string);
    }

    /**
     * Get current theme name
     */
    public function getCurrentTheme() {
        return $this->currentTheme;
    }

    /**
     * Format a date
     */
    public function formatDate($timestamp, $format = 'Y-m-d H:i:s') {
        if (is_string($timestamp)) {
            $timestamp = strtotime($timestamp);
        }
        return date($format, $timestamp);
    }

    /**
     * Get relative time (e.g., "2 hours ago")
     */
    public function timeAgo($timestamp) {
        if (is_string($timestamp)) {
            $timestamp = strtotime($timestamp);
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return $diff . ' second' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        $diff = round($diff / 60);
        if ($diff < 60) {
            return $diff . ' minute' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        $diff = round($diff / 60);
        if ($diff < 24) {
            return $diff . ' hour' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        $diff = round($diff / 24);
        if ($diff < 7) {
            return $diff . ' day' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        if ($diff < 30) {
            $diff = round($diff / 7);
            return $diff . ' week' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        if ($diff < 365) {
            $diff = round($diff / 30);
            return $diff . ' month' . ($diff !== 1 ? 's' : '') . ' ago';
        }

        $diff = round($diff / 365);
        return $diff . ' year' . ($diff !== 1 ? 's' : '') . ' ago';
    }

    /**
     * Generate a URL
     */
    public function url($path = '') {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        return $protocol . '://' . $host . '/' . ltrim($path, '/');
    }

    /**
     * Get asset URL
     */
    public function asset($path) {
        return $this->url('assets/' . ltrim($path, '/'));
    }
}
