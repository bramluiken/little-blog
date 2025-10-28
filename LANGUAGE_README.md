# Multi-Lingual Support Documentation

## Overview

Little Blog now supports multiple languages with full internationalization capabilities. The system includes support for English (en) and Dutch (nl) out of the box, with easy extensibility for additional languages.

## Features

- **Language Detection**: Automatic detection from user preferences, browser settings, or database
- **Session-based Storage**: Language preferences stored in user sessions
- **Database Persistence**: Language preferences saved for authenticated users and guests
- **Dynamic Language Switching**: Real-time language switching via dropdown selector
- **PHP Template Integration**: Full translation support in all PHP views
- **JavaScript Translation**: Client-side translation system for dynamic content
- **Plural Forms**: Built-in plural form support for count-based translations
- **Relative Time**: Internationalized relative time formatting ("2 hours ago", etc.)
- **Fallback Support**: Graceful fallback to default language when translations are missing

## File Structure

```
src/
├── core/
│   ├── Language.php                # Core language class
│   └── Template.php                # Updated with language methods
├── translations/
│   ├── en.php                      # English translations
│   └── nl.php                      # Dutch translations
├── controllers/
│   └── LanguageController.php      # Language switching controller
└── config/
    └── app.php                     # Language configuration

public/
├── js/
│   ├── language.js                 # JavaScript language helper
│   ├── language-switcher.js       # Language selector functionality
│   └── app.js                      # Updated with translations
└── index.php                       # Updated with language detection

database/
└── migrations/
    └── 001_add_language_preferences.sql  # Database migration
```

## Installation

### 1. Database Migration

Run the database migration to add language preference columns:

```sql
-- Run this migration
psql -U littleblog_user -d littleblog -f database/migrations/001_add_language_preferences.sql
```

Or manually execute:

```sql
ALTER TABLE users ADD COLUMN language VARCHAR(5) DEFAULT 'en' NOT NULL;
ALTER TABLE guests ADD COLUMN language VARCHAR(5) DEFAULT 'en' NOT NULL;
CREATE INDEX idx_users_language ON users(language);
CREATE INDEX idx_guests_language ON guests(language);
```

### 2. Configuration

The language configuration is in `src/config/app.php`:

```php
define('DEFAULT_LOCALE', 'en');
define('AVAILABLE_LOCALES', ['en', 'nl']);
define('LOCALE_NAMES', [
    'en' => 'English',
    'nl' => 'Nederlands'
]);
```

## Usage

### PHP Templates

Use the `trans()` or `__()` method in your PHP views:

```php
<!-- Simple translation -->
<h1><?= $this->trans('nav.home') ?></h1>

<!-- Translation with parameters -->
<span><?= $this->trans('nav.hello', ['name' => $username]) ?></span>

<!-- Plural forms -->
<span><?= $this->transChoice('reply.replies', $count) ?></span>

<!-- Relative time -->
<span><?= $this->timeAgo($timestamp) ?></span>
```

### JavaScript

Use the global `language` object in JavaScript:

```javascript
// Simple translation
const text = language.trans('reply.posting');

// Translation with parameters
const message = language.trans('nav.hello', { name: 'John' });

// Get current locale
const locale = language.getLocale(); // Returns 'en' or 'nl'
```

### Adding Translations

#### PHP Views
Available translations are exposed to JavaScript in `layouts/main.php`. To add new translations:

```php
window.APP_TRANSLATIONS = <?= json_encode([
    'reply' => [
        'posting' => $this->trans('reply.posting'),
        // Add more translations here
    ],
]) ?>;
```

## Adding a New Language

### 1. Create Translation File

Create a new file in `src/translations/` with the ISO 639-1 language code:

```php
// src/translations/es.php (Spanish example)
<?php
return [
    'nav' => [
        'home' => 'Inicio',
        'new_blurt' => 'Nuevo Mensaje',
        // ... more translations
    ],
    // ... other sections
];
```

### 2. Update Configuration

Add the language to `src/config/app.php`:

```php
define('AVAILABLE_LOCALES', ['en', 'nl', 'es']);
define('LOCALE_NAMES', [
    'en' => 'English',
    'nl' => 'Nederlands',
    'es' => 'Español'
]);
```

### 3. Test

The language will automatically appear in the language selector dropdown.

## Translation Keys Structure

Translation keys use dot notation for organization:

```
feature.component.element
```

Examples:
- `nav.home` - Navigation > Home
- `blurt.create_new` - Blurt > Create New
- `reply.posted_success` - Reply > Posted Success
- `form.save` - Form > Save Button

### Main Translation Sections

1. **nav** - Navigation elements
2. **footer** - Footer content
3. **auth** - Authentication pages
4. **blurt** - Blurt (post) related
5. **reply** - Reply system
6. **message** - Private messaging
7. **form** - Form elements
8. **validation** - Validation messages
9. **time** - Time/date formats
10. **common** - Common UI elements
11. **error** - Error messages
12. **settings** - Settings page
13. **guest** - Guest authentication
14. **pagination** - Pagination controls

## Language Detection Priority

The system detects language in this order:

1. **Session Storage** (`$_SESSION['locale']`)
2. **User Preference** (from `users.language` in database)
3. **Guest Preference** (from `guests.language` in database)
4. **Browser Language** (from `Accept-Language` header)
5. **Default Language** (fallback to `DEFAULT_LOCALE`)

## API Endpoints

### POST /set-language

Change the current user's language preference.

**Request:**
```javascript
fetch('/set-language', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: new URLSearchParams({ locale: 'nl' })
})
```

**Response:**
```json
{
    "success": true,
    "locale": "nl"
}
```

## Plural Forms

The system supports plural forms using the `transChoice()` method:

```php
// Translation file
'replies.one' => 'reply',
'replies.many' => 'replies',

// Usage
<?= $this->transChoice('replies', $count) ?>
```

This automatically selects:
- `replies.one` when count is 1
- `replies.many` when count is not 1

## Current Language Support

### English (en) ✅
- Complete translation coverage
- Base language for fallback

### Dutch (nl) ✅
- Complete translation coverage
- Native Dutch translations

## Best Practices

1. **Always use translation keys** instead of hardcoded strings
2. **Use parameters** for dynamic content: `trans('welcome', ['name' => $name])`
3. **Organize keys logically** by feature and component
4. **Test with multiple languages** to ensure UI doesn't break
5. **Keep translations concise** for better UI consistency
6. **Document new keys** when adding features

## Troubleshooting

### Translations not showing

1. Check that the translation key exists in `src/translations/{locale}.php`
2. Verify the locale is in `AVAILABLE_LOCALES`
3. Clear session and reload: `session_destroy();`

### Language not persisting

1. Ensure database migration has been run
2. Check that sessions are started properly
3. Verify the `/set-language` endpoint is accessible

### Missing translations in JavaScript

1. Check that translations are exposed in `layouts/main.php`
2. Verify `language.js` and `language-switcher.js` are loaded
3. Check browser console for errors

## Performance Considerations

- Translations are loaded on-demand per locale
- Cached in memory after first load
- Session storage prevents repeated database queries
- Minimal overhead with proper caching

## Future Enhancements

Potential improvements for future versions:

1. **Translation Management UI** - Admin interface for managing translations
2. **Export/Import** - JSON/CSV export for translator collaboration
3. **RTL Support** - Right-to-left language support (Arabic, Hebrew)
4. **Lazy Loading** - Load translations only when needed
5. **Translation Versioning** - Track translation changes over time
6. **Crowdsourced Translations** - Community translation contributions
7. **Machine Translation Integration** - DeepL or Google Translate API

## Credits

Implemented: 2025-10-28
Languages: English, Nederlands (Dutch)
System: Custom lightweight language system
