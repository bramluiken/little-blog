# Theme System Documentation

## Philosophy

**The filesystem is the source of truth for themes.** The database only tracks which theme is currently active.

- ✅ Themes are defined by directories in `themes/`
- ✅ Each theme must have a `theme.json` file
- ✅ Database is synced from filesystem, not the other way around
- ✅ Adding a theme = creating a folder with theme.json
- ✅ Removing a theme = deleting the folder

## Quick Start

### Creating a New Theme

1. Create a directory in `themes/`:
```bash
mkdir themes/my-theme
```

2. Create `theme.json`:
```json
{
    "name": "my-theme",
    "display_name": "My Custom Theme",
    "version": "1.0.0",
    "author": "Your Name",
    "description": "A beautiful theme",
    "settings": {
        "color_scheme": "light"
    }
}
```

3. Run the initialization script:
```bash
php scripts/init-themes.php
```

4. Your theme is now available in the database!

### Activating a Theme

**Option 1: SQL**
```sql
UPDATE themes SET active = FALSE WHERE active = TRUE;
UPDATE themes SET active = TRUE WHERE name = 'my-theme';
```

**Option 2: Re-run initialization (will preserve active theme)**
```bash
php scripts/init-themes.php
```

## Theme Structure

```
themes/
└── my-theme/
    ├── theme.json       # Required: Theme metadata
    ├── README.md        # Recommended: Documentation
    ├── css/
    │   └── style.css    # Theme styles
    ├── js/
    │   └── custom.js    # Optional enhancements
    └── templates/       # Optional template overrides
        ├── layouts/
        ├── partials/
        └── ...
```

## theme.json Schema

```json
{
    "name": "theme-name",           // Required: matches folder name
    "display_name": "Theme Name",   // Required: human-readable name
    "version": "1.0.0",             // Required: semver
    "author": "Author Name",        // Recommended
    "description": "Description",   // Recommended
    "settings": {                   // Optional: any custom settings
        "color_scheme": "light",
        "layout": "default",
        "custom_key": "custom_value"
    }
}
```

## Available Themes

Run `php scripts/init-themes.php` to see all available themes:

```bash
$ php scripts/init-themes.php

🎨 Little Blog Theme Initialization
=====================================

Found 3 theme(s):
  - default: Default Theme (v1.0.0)
  - dark: Dark Theme (v1.0.0)
  - sidebar: Sidebar Theme (v1.0.0)

Current theme status:
  [✓ ACTIVE] Default Theme (default)
  [  inactive] Dark Theme (dark)
  [  inactive] Sidebar Theme (sidebar)

✅ Theme initialization complete!
```

## Syncing Themes

The `init-themes.php` script:

1. **Scans** `themes/` directory
2. **Validates** each theme has `theme.json`
3. **Syncs** to database:
   - Adds new themes (inactive by default)
   - Updates existing themes
   - Removes deleted themes
4. **Preserves** currently active theme
5. **Auto-activates** 'default' if no active theme exists

## Workflow Examples

### Adding a Theme to Production

```bash
# 1. Create theme locally
mkdir themes/production-theme
# ... add theme files ...

# 2. Commit to git
git add themes/production-theme
git commit -m "Add production theme"

# 3. Deploy to server
git push
ssh user@server "cd /var/www/app && git pull"

# 4. Sync themes
ssh user@server "cd /var/www/app && php scripts/init-themes.php"

# 5. Activate (optional)
ssh user@server "psql -d littleblog -c \"UPDATE themes SET active = FALSE; UPDATE themes SET active = TRUE WHERE name = 'production-theme';\""
```

### Removing a Theme

```bash
# 1. Delete theme directory
rm -rf themes/old-theme

# 2. Sync database (will auto-remove)
php scripts/init-themes.php

# Note: If the removed theme was active, 'default' will be activated
```

### Updating a Theme

```bash
# 1. Edit theme files
vim themes/my-theme/css/style.css
vim themes/my-theme/theme.json  # Update version

# 2. Sync database (will update metadata)
php scripts/init-themes.php

# Theme is automatically updated!
```

## Best Practices

1. **Always use init-themes.php** after:
   - Cloning the repository
   - Adding a new theme
   - Removing a theme
   - Updating theme.json

2. **Version your themes** in theme.json using semantic versioning

3. **Document your themes** with a README.md in each theme directory

4. **Test themes locally** before deploying

5. **Keep 'default' theme** - it's the fallback

## Integration with Deployment

Add to your deployment script:

```bash
#!/bin/bash
# deploy.sh

git pull
composer install --no-dev
php scripts/init-themes.php
# ... other deployment steps ...
```

## Troubleshooting

**Theme not showing up:**
```bash
# Check theme.json exists and is valid
cat themes/my-theme/theme.json | python -m json.tool

# Re-sync
php scripts/init-themes.php
```

**Active theme reverted to default:**
This happens when the active theme is deleted. Re-activate your theme:
```sql
UPDATE themes SET active = TRUE WHERE name = 'your-theme';
```

**Changes not appearing:**
1. Clear browser cache (Ctrl+Shift+R)
2. Check theme is active: `SELECT * FROM themes WHERE active = TRUE;`
3. Verify theme files exist in filesystem

## Architecture

```
themes/           ← Source of truth (filesystem)
    ↓
init-themes.php   ← Sync script
    ↓
themes table      ← Database (tracks active theme only)
    ↓
Template.php      ← Loads active theme at runtime
    ↓
Browser           ← Rendered with active theme
```

## Security Notes

- Theme names are validated (alphanumeric, dashes, underscores only)
- JSON is parsed safely with error handling
- Database operations use prepared statements
- File paths are validated to prevent directory traversal

## See Also

- [themes/README.md](themes/README.md) - Complete theming guide
- [themes/sidebar/README.md](themes/sidebar/README.md) - Sidebar theme example
- [src/core/Template.php](src/core/Template.php) - Theme loading implementation
