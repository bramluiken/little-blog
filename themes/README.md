# Little Blog Theming System

The Little Blog theming system allows you to fully customize the appearance and structure of your blog without modifying core files.

## How Theming Works

### Theme Structure

Each theme is a directory under `themes/` with the following structure:

```
themes/
├── your-theme/
│   ├── theme.json         # Theme metadata
│   ├── css/               # Theme-specific styles
│   │   └── style.css      # Override or extend core styles
│   ├── js/                # Theme-specific JavaScript (optional)
│   │   └── custom.js      # Additional functionality
│   └── templates/         # Template overrides (optional)
│       ├── layouts/
│       │   └── main.php   # Override main layout
│       ├── blurts/
│       │   └── feed.php   # Override feed view
│       └── partials/
│           └── header.php # Override header partial
```

### Asset Loading Order

**CSS:**
1. Core styles: `/css/style.css` (base styles, always loaded)
2. Theme styles: `/themes/{theme-name}/css/style.css` (overrides/extends core styles)

**JavaScript:**
1. Core scripts: `/js/app.js`, `/js/reply-form.js` (essential functionality, always loaded from public/)
2. Theme scripts: `/themes/{theme-name}/js/*.js` (optional theme enhancements only)

**⚠️ Important:** Core JavaScript files (`app.js`, `reply-form.js`) should NEVER be copied to themes. They remain in `public/js/` and are always loaded. Themes can only ADD additional JavaScript for enhancements, not replace core functionality.

### Template Override Priority

When rendering a view, the Template engine checks in this order:
1. Theme template: `themes/{active-theme}/templates/{view}.php`
2. Core template: `src/views/{view}.php` (fallback)

## Creating a New Theme

### 1. Create Theme Directory

```bash
mkdir -p themes/my-theme/css
mkdir -p themes/my-theme/js
mkdir -p themes/my-theme/templates
```

### 2. Create theme.json

```json
{
    "name": "my-theme",
    "display_name": "My Custom Theme",
    "version": "1.0.0",
    "author": "Your Name",
    "description": "A beautiful custom theme",
    "settings": {
        "color_scheme": "light",
        "font_family": "system-ui",
        "customizable": true
    }
}
```

### 3. Create Custom Styles

**Option A: Override CSS Variables (Recommended)**

Create `themes/my-theme/css/style.css`:

```css
/* Only override CSS variables for a quick theme */
:root {
    --color-primary: #8b5cf6;
    --color-background: #faf5ff;
    --color-surface: #f5f3ff;
    --color-text: #1f2937;
}
```

**Option B: Complete Style Override**

Copy the core `public/css/style.css` to your theme and modify everything.

### 4. Add Custom JavaScript (Optional)

**Note:** This is for ADDITIONAL functionality only. Core JavaScript always loads from `public/js/`.

Create `themes/my-theme/js/custom.js`:

```javascript
// Add theme-specific ENHANCEMENTS (not replacements)
// Core functionality (app.js, reply-form.js) is always loaded first

console.log('My custom theme enhancements loaded!');

// Example: Add a theme-specific feature
document.addEventListener('DOMContentLoaded', () => {
    // Add animations
    document.querySelectorAll('.blurt-card').forEach(card => {
        card.classList.add('theme-animation');
    });
});
```

**⚠️ Do NOT copy core JavaScript files to your theme!** The core `app.js` and `reply-form.js` files contain essential functionality and must remain in `public/js/`.

### 5. Override Templates (Optional)

To customize HTML structure, copy templates from `src/views/` to your theme:

```bash
cp src/views/blurts/feed.php themes/my-theme/templates/blurts/feed.php
```

Then edit `themes/my-theme/templates/blurts/feed.php` with your changes.

### 6. Activate Your Theme

**Via Database:**

```sql
-- Deactivate all themes
UPDATE themes SET active = FALSE;

-- Insert and activate your theme
INSERT INTO themes (name, display_name, active)
VALUES ('my-theme', 'My Custom Theme', TRUE)
ON CONFLICT (name) DO UPDATE SET active = TRUE;
```

**Via Admin Interface:** (if implemented)
- Go to Settings > Themes
- Select your theme and click "Activate"

## Example Themes

### Default Theme (`themes/default/`)
The default light theme that comes with Little Blog. Includes all core styles and functionality.

### Dark Theme (`themes/dark/`)
A demonstration dark theme showing how to override CSS variables for a completely different look.

**To activate the dark theme:**

```sql
UPDATE themes SET active = FALSE;
UPDATE themes SET active = TRUE WHERE name = 'dark';
```

Or manually set in database:

```sql
INSERT INTO themes (name, display_name, active)
VALUES ('dark', 'Dark Theme', TRUE)
ON CONFLICT (name) DO UPDATE SET active = TRUE;
```

## Theme Development Tips

### 1. Use CSS Variables

The core stylesheet uses CSS variables extensively. Override these for quick theme changes:

```css
:root {
    --color-primary: #yourcolor;
    --color-background: #yourcolor;
    --color-surface: #yourcolor;
    --color-border: #yourcolor;
    --color-text: #yourcolor;
    --border-radius: 8px;
    --spacing-md: 1rem;
    /* ... etc */
}
```

### 2. Incremental Overrides

Your theme CSS loads AFTER core CSS, so you only need to include what changes:

```css
/* themes/my-theme/css/style.css */
/* Only include what you're changing */

:root {
    --color-primary: #8b5cf6;
}

.blurt-card {
    border-radius: 12px; /* Override just the border radius */
}
```

### 3. Template Overrides

Only override templates you need to change. Non-overridden templates will use core versions automatically.

### 4. Test Your Theme

- Test with different content lengths
- Verify responsive design on mobile
- Check dark/light mode if applicable
- Test all interactive features (reply forms, buttons, etc.)

### 5. JavaScript Considerations

**⚠️ IMPORTANT: Core JavaScript is NOT themeable**

- Core scripts (`app.js`, `reply-form.js`) are essential functionality and always load from `public/js/`
- Theme JS is for ENHANCEMENTS ONLY, not replacements
- Theme JS loads after core JS, so you can extend (not replace) core functionality
- Use namespacing to avoid conflicts with core code

```javascript
// Good: Namespaced theme enhancements
const MyTheme = {
    init() {
        // Add theme-specific features
        this.addAnimations();
    },

    addAnimations() {
        // Enhance existing functionality
        document.querySelectorAll('.blurt-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'scale(1.02)';
            });
        });
    }
};

MyTheme.init();
```

**Bad examples (DO NOT DO THIS):**
```javascript
// ❌ BAD: Trying to replace core functionality
LittleBlog.init = function() { /* ... */ };  // Will break the app!

// ❌ BAD: Overriding core methods
LittleBlog.setupCollapsibleReplies = function() { /* ... */ };  // Will break features!
```

## Available Template Override Locations

You can override any of these templates:

**Layouts:**
- `layouts/main.php` - Main page layout

**Blurt Views:**
- `blurts/feed.php` - Main feed page
- `blurts/single.php` - Single blurt view
- `blurts/create.php` - Create blurt form
- `blurts/edit.php` - Edit blurt form

**Partials:**
- `partials/header.php` - Site header
- `partials/footer.php` - Site footer
- `partials/reply-item.php` - Individual reply display

**Auth Views:**
- `auth/login.php` - Login page

**Message Views:**
- `messages/compose.php` - Compose message form

**Guest Views:**
- `guest/auth.php` - Guest authentication page

**Email Templates:**
- `emails/new-reply.php` - New reply notification
- `emails/new-message.php` - New message notification
- `emails/guest-auth-link.php` - Guest auth link email

## Nginx Configuration

Ensure your nginx config includes the theme assets location:

```nginx
location /themes/ {
    alias /var/www/little-blog/themes/;
    expires 1y;
    add_header Cache-Control "public, immutable";
    access_log off;
}
```

## Theme API (Template Methods)

Available methods in templates:

```php
// Get current theme name
$this->getCurrentTheme()

// Get theme metadata
$this->getThemeMetadata()

// Get theme asset URL
$this->themeAsset('css', 'custom.css')
$this->themeAsset('js', 'script.js')
$this->themeAsset('images', 'logo.png')

// Check if theme has specific asset
$this->hasThemeAsset('css', 'dark-mode.css')

// Get all theme styles (auto-loaded in layout)
$this->getThemeStyles()

// Get all theme scripts (auto-loaded in layout)
$this->getThemeScripts()
```

## Troubleshooting

**Theme not loading:**
- Check database: `SELECT * FROM themes WHERE active = TRUE;`
- Verify theme directory exists and has correct structure
- Check nginx logs for 404 errors on assets
- Clear browser cache

**Styles not applying:**
- Verify CSS file exists in `themes/{name}/css/style.css`
- Check browser console for loading errors
- Ensure proper CSS cascade (theme CSS loads after core)
- Hard refresh browser (Ctrl+Shift+R)

**Templates not overriding:**
- Verify file path matches exactly: `themes/{name}/templates/{view}.php`
- Check file permissions
- Review PHP error logs

## Best Practices

1. **Don't modify core files** - Always create a theme
2. **Use version control** - Track your theme in git
3. **Document your changes** - Add comments in your theme files
4. **Test thoroughly** - Verify all pages and features work
5. **Keep it simple** - Override only what you need to change
6. **Responsive design** - Ensure mobile compatibility
7. **Accessibility** - Maintain WCAG standards
8. **Performance** - Optimize images and minify CSS/JS for production

## Contributing Themes

To share your theme with the community:

1. Create a theme following this structure
2. Include a README in your theme directory
3. Add screenshots
4. Test thoroughly
5. Submit as a pull request or share in the community forum

---

For more information, see the main README.md or visit the documentation.
