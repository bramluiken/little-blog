<?php

namespace Core;

/**
 * Language - Internationalization class for multi-lingual support
 *
 * Handles loading and managing translations for the application.
 * Supports parameter substitution and fallback to default language.
 */
class Language
{
    private static ?Language $instance = null;
    private string $currentLocale;
    private string $defaultLocale;
    private array $translations = [];
    private array $loadedLocales = [];
    private string $translationsPath;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct(string $defaultLocale = 'en', string $translationsPath = null)
    {
        $this->defaultLocale = $defaultLocale;
        $this->currentLocale = $defaultLocale;
        $this->translationsPath = $translationsPath ?? __DIR__ . '/../translations';
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(string $defaultLocale = 'en', string $translationsPath = null): Language
    {
        if (self::$instance === null) {
            self::$instance = new self($defaultLocale, $translationsPath);
        }
        return self::$instance;
    }

    /**
     * Set the current locale
     */
    public function setLocale(string $locale): void
    {
        $this->currentLocale = $locale;
        $this->loadTranslations($locale);
    }

    /**
     * Get the current locale
     */
    public function getLocale(): string
    {
        return $this->currentLocale;
    }

    /**
     * Get the default locale
     */
    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    /**
     * Load translations for a specific locale
     */
    private function loadTranslations(string $locale): void
    {
        if (isset($this->loadedLocales[$locale])) {
            return; // Already loaded
        }

        $translationFile = $this->translationsPath . '/' . $locale . '.php';

        if (!file_exists($translationFile)) {
            error_log("Translation file not found: {$translationFile}");
            return;
        }

        $translations = require $translationFile;

        if (!is_array($translations)) {
            error_log("Translation file must return an array: {$translationFile}");
            return;
        }

        $this->translations[$locale] = $translations;
        $this->loadedLocales[$locale] = true;
    }

    /**
     * Translate a key with optional parameter substitution
     *
     * @param string $key Translation key in dot notation (e.g., 'home.title')
     * @param array $params Associative array of parameters to substitute (e.g., ['name' => 'John'])
     * @param string|null $locale Override the current locale for this translation
     * @return string Translated string or the key if translation not found
     */
    public function trans(string $key, array $params = [], ?string $locale = null): string
    {
        $locale = $locale ?? $this->currentLocale;

        // Load translations if not already loaded
        if (!isset($this->loadedLocales[$locale])) {
            $this->loadTranslations($locale);
        }

        // Try to get translation from current locale
        $translation = $this->getNestedValue($this->translations[$locale] ?? [], $key);

        // Fallback to default locale if not found and not already using default
        if ($translation === null && $locale !== $this->defaultLocale) {
            if (!isset($this->loadedLocales[$this->defaultLocale])) {
                $this->loadTranslations($this->defaultLocale);
            }
            $translation = $this->getNestedValue($this->translations[$this->defaultLocale] ?? [], $key);
        }

        // If still not found, return the key itself
        if ($translation === null) {
            error_log("Translation key not found: {$key} for locale: {$locale}");
            return $key;
        }

        // Substitute parameters
        if (!empty($params)) {
            foreach ($params as $paramKey => $paramValue) {
                $translation = str_replace('{' . $paramKey . '}', $paramValue, $translation);
            }
        }

        return $translation;
    }

    /**
     * Get value from nested array using dot notation
     */
    private function getNestedValue(array $array, string $key): ?string
    {
        $keys = explode('.', $key);
        $value = $array;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return is_string($value) ? $value : null;
    }

    /**
     * Translate with plural support
     *
     * @param string $key Base translation key
     * @param int $count Number to determine plural form
     * @param array $params Additional parameters including 'count'
     * @return string Translated string with plural form
     */
    public function transChoice(string $key, int $count, array $params = []): string
    {
        $params['count'] = $count;

        // Try plural key first (e.g., 'replies.many' for count > 1)
        $pluralKey = $count === 1 ? $key . '.one' : $key . '.many';
        $translation = $this->trans($pluralKey, $params);

        // If plural key doesn't exist, try base key
        if ($translation === $pluralKey) {
            $translation = $this->trans($key, $params);
        }

        return $translation;
    }

    /**
     * Check if a translation key exists
     */
    public function has(string $key, ?string $locale = null): bool
    {
        $locale = $locale ?? $this->currentLocale;

        if (!isset($this->loadedLocales[$locale])) {
            $this->loadTranslations($locale);
        }

        return $this->getNestedValue($this->translations[$locale] ?? [], $key) !== null;
    }

    /**
     * Get all available locales based on translation files
     */
    public function getAvailableLocales(): array
    {
        if (!is_dir($this->translationsPath)) {
            return [];
        }

        $locales = [];
        $files = scandir($this->translationsPath);

        foreach ($files as $file) {
            if (preg_match('/^([a-z]{2})\.php$/', $file, $matches)) {
                $locales[] = $matches[1];
            }
        }

        return $locales;
    }

    /**
     * Format relative time (e.g., "2 hours ago")
     */
    public function relativeTime(\DateTime $dateTime): string
    {
        $now = new \DateTime();
        $diff = $now->getTimestamp() - $dateTime->getTimestamp();

        if ($diff < 60) {
            $count = max(1, $diff);
            return $this->transChoice('time.seconds_ago', $count);
        } elseif ($diff < 3600) {
            $count = floor($diff / 60);
            return $this->transChoice('time.minutes_ago', (int)$count);
        } elseif ($diff < 86400) {
            $count = floor($diff / 3600);
            return $this->transChoice('time.hours_ago', (int)$count);
        } elseif ($diff < 604800) {
            $count = floor($diff / 86400);
            return $this->transChoice('time.days_ago', (int)$count);
        } elseif ($diff < 2592000) {
            $count = floor($diff / 604800);
            return $this->transChoice('time.weeks_ago', (int)$count);
        } elseif ($diff < 31536000) {
            $count = floor($diff / 2592000);
            return $this->transChoice('time.months_ago', (int)$count);
        } else {
            $count = floor($diff / 31536000);
            return $this->transChoice('time.years_ago', (int)$count);
        }
    }
}
