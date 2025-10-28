#!/usr/bin/env php
<?php

/**
 * Theme Initialization Script
 *
 * Scans the themes/ directory and syncs theme.json files to the database
 * The filesystem is the source of truth - database just tracks active theme
 *
 * Usage: php scripts/init-themes.php
 */

// Define BASE_PATH for the application
define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/../src/core/Database.php';

echo "🎨 Little Blog Theme Initialization\n";
echo "=====================================\n\n";

try {
    $db = Database::getInstance();

    // Get all theme directories
    $themesDir = __DIR__ . '/../themes';
    $themes = [];

    if (!is_dir($themesDir)) {
        die("❌ Error: themes/ directory not found\n");
    }

    $dirs = scandir($themesDir);
    foreach ($dirs as $dir) {
        if ($dir === '.' || $dir === '..') continue;

        $themePath = $themesDir . '/' . $dir;
        if (!is_dir($themePath)) continue;

        $themeJsonPath = $themePath . '/theme.json';
        if (!file_exists($themeJsonPath)) {
            echo "⚠️  Warning: {$dir}/ missing theme.json, skipping\n";
            continue;
        }

        $themeData = json_decode(file_get_contents($themeJsonPath), true);
        if (!$themeData) {
            echo "⚠️  Warning: {$dir}/theme.json is invalid JSON, skipping\n";
            continue;
        }

        $themes[$dir] = $themeData;
    }

    if (empty($themes)) {
        die("❌ Error: No valid themes found in themes/\n");
    }

    echo "Found " . count($themes) . " theme(s):\n";
    foreach ($themes as $name => $data) {
        echo "  - {$name}: {$data['display_name']} (v{$data['version']})\n";
    }
    echo "\n";

    // Check if any themes exist in database
    $existingThemes = $db->query("SELECT name, active FROM themes");
    $existingNames = array_column($existingThemes, 'name');
    $activeTheme = null;

    foreach ($existingThemes as $theme) {
        if ($theme['active']) {
            $activeTheme = $theme['name'];
            break;
        }
    }

    echo "Syncing themes to database...\n";

    foreach ($themes as $name => $data) {
        $displayName = $data['display_name'] ?? ucfirst($name);
        $settingsJson = json_encode($data['settings'] ?? []);

        // Check if theme exists
        $existing = $db->queryOne("SELECT id FROM themes WHERE name = ?", [$name]);

        if ($existing) {
            // Update existing theme
            $db->execute(
                "UPDATE themes SET display_name = ?, settings_json = ?, updated_at = CURRENT_TIMESTAMP WHERE name = ?",
                [$displayName, $settingsJson, $name]
            );
            echo "  ✓ Updated: {$name}\n";
        } else {
            // Insert new theme (inactive by default, unless it's 'default' and no active theme exists)
            $isActive = ($name === 'default' && $activeTheme === null) ? true : false;

            $db->execute(
                "INSERT INTO themes (name, display_name, active, settings_json) VALUES (?, ?, ?, ?)",
                [$name, $displayName, $isActive, $settingsJson]
            );
            echo "  ✓ Added: {$name}" . ($isActive ? " (activated)" : "") . "\n";

            if ($isActive) {
                $activeTheme = $name;
            }
        }
    }

    // Remove themes from database that no longer exist in filesystem
    if (!empty($existingNames)) {
        foreach ($existingNames as $existingName) {
            if (!isset($themes[$existingName])) {
                $db->execute("DELETE FROM themes WHERE name = ?", [$existingName]);
                echo "  ✗ Removed: {$existingName} (no longer in themes/)\n";

                if ($existingName === $activeTheme) {
                    // Activate default theme if active theme was removed
                    $db->execute("UPDATE themes SET active = TRUE WHERE name = 'default'");
                    $activeTheme = 'default';
                    echo "  → Activated 'default' theme\n";
                }
            }
        }
    }

    echo "\n";

    // Display current status
    $allThemes = $db->query("SELECT name, display_name, active FROM themes ORDER BY name");

    echo "Current theme status:\n";
    foreach ($allThemes as $theme) {
        $status = $theme['active'] ? '✓ ACTIVE' : '  inactive';
        echo "  [{$status}] {$theme['display_name']} ({$theme['name']})\n";
    }

    echo "\n✅ Theme initialization complete!\n";

} catch (Exception $e) {
    die("\n❌ Error: " . $e->getMessage() . "\n");
}
