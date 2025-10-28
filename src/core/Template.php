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
    private $language;

    public function __construct() {
        $this->viewsPath = __DIR__ . '/../views';
        $this->loadActiveTheme();
        $this->initializeLanguage();
    }

    /**
     * Initialize Language support
     */
    private function initializeLanguage() {
        $this->language = \Core\Language::getInstance(DEFAULT_LOCALE);

        // Set locale from session or use default
        if (isset($_SESSION['locale']) && in_array($_SESSION['locale'], AVAILABLE_LOCALES)) {
            $this->language->setLocale($_SESSION['locale']);
        }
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
        // Using EXTR_SKIP to prevent overwriting existing variables
        // Safe to use here as data is controlled by the application
        extract($this->data, EXTR_SKIP);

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

        // Using EXTR_SKIP for safety
        extract($partialData, EXTR_SKIP);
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
     * Now uses Language for translations
     */
    public function timeAgo($timestamp) {
        if (is_string($timestamp)) {
            $timestamp = strtotime($timestamp);
        }

        $dateTime = new \DateTime();
        $dateTime->setTimestamp($timestamp);

        return $this->language->relativeTime($dateTime);
    }

    /**
     * Translate a key
     */
    public function trans($key, $params = []) {
        return $this->language->trans($key, $params);
    }

    /**
     * Translate with plural support
     */
    public function transChoice($key, $count, $params = []) {
        return $this->language->transChoice($key, $count, $params);
    }

    /**
     * Alias for trans (shorthand)
     */
    public function __($key, $params = []) {
        return $this->trans($key, $params);
    }

    /**
     * Get current locale
     */
    public function getLocale() {
        return $this->language->getLocale();
    }

    /**
     * Get available locales
     */
    public function getAvailableLocales() {
        return AVAILABLE_LOCALES;
    }

    /**
     * Get locale names
     */
    public function getLocaleNames() {
        return LOCALE_NAMES;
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

    /**
     * Get theme asset URL (CSS, JS, images, etc.)
     * Falls back to core asset if theme asset doesn't exist
     */
    public function themeAsset($type, $filename) {
        $themeAssetPath = '/themes/' . $this->currentTheme . '/' . $type . '/' . ltrim($filename, '/');
        $coreAssetPath = '/' . $type . '/' . ltrim($filename, '/');

        // Check if theme asset exists
        $themeFile = __DIR__ . '/../../' . $themeAssetPath;

        if (file_exists($themeFile)) {
            return $this->url($themeAssetPath);
        }

        // Fallback to core asset
        return $this->url($coreAssetPath);
    }

    /**
     * Get all CSS files for the current theme
     * Returns array of CSS file URLs in load order
     * Theme CSS completely replaces core CSS (not extends)
     */
    public function getThemeStyles() {
        $styles = [];

        // Check if theme has its own CSS
        $themeStylePath = __DIR__ . '/../../themes/' . $this->currentTheme . '/css/style.css';
        if (file_exists($themeStylePath)) {
            // Theme has CSS - use ONLY theme CSS
            $styles[] = $this->url('/themes/' . $this->currentTheme . '/css/style.css');
        } else {
            // Theme has no CSS - fallback to core CSS
            $coreStylePath = __DIR__ . '/../../public/css/style.css';
            if (file_exists($coreStylePath)) {
                $styles[] = $this->url('/css/style.css');
            }
        }

        return $styles;
    }

    /**
     * Get all JavaScript files for the current theme
     * Returns array of JS file URLs in load order
     * Core scripts are always loaded first, then optional theme scripts
     */
    public function getThemeScripts() {
        $scripts = [];

        // Core scripts - ALWAYS load these from public/js/
        $coreScripts = [
            'app.js',
            'reply-form.js'
        ];

        foreach ($coreScripts as $script) {
            $corePath = __DIR__ . '/../../public/js/' . $script;
            if (file_exists($corePath)) {
                $scripts[] = $this->url('/js/' . $script);
            }
        }

        // Theme-specific additional scripts (optional)
        // These are for theme enhancements, not replacements
        $themeJsDir = __DIR__ . '/../../themes/' . $this->currentTheme . '/js/';
        if (is_dir($themeJsDir)) {
            $themeScripts = glob($themeJsDir . '*.js');
            foreach ($themeScripts as $scriptPath) {
                $filename = basename($scriptPath);
                $scripts[] = $this->url('/themes/' . $this->currentTheme . '/js/' . $filename);
            }
        }

        return $scripts;
    }

    /**
     * Check if current theme has a specific asset
     */
    public function hasThemeAsset($type, $filename) {
        $themeFile = __DIR__ . '/../../themes/' . $this->currentTheme . '/' . $type . '/' . ltrim($filename, '/');
        return file_exists($themeFile);
    }

    /**
     * Get theme metadata
     */
    public function getThemeMetadata() {
        $themeJsonPath = __DIR__ . '/../../themes/' . $this->currentTheme . '/theme.json';

        if (file_exists($themeJsonPath)) {
            $json = file_get_contents($themeJsonPath);
            return json_decode($json, true);
        }

        return null;
    }
}
