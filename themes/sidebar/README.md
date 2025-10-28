# Sidebar Theme

A vibrant, colorful theme with fixed sidebar navigation featuring warm greens and oranges contrasting against slate gray backgrounds.

## Preview

![Theme Colors](preview.png)

**Color Palette:**
- **Primary Green**: `#10b981` (Emerald)
- **Accent Orange**: `#f97316` (Vibrant Orange)
- **Slate Gray**: `#475569` (Warm Slate)
- **Background**: Light gradient with warm tones

## Features

### Layout
- **Fixed Sidebar Navigation** - Always visible on the left side
- **Responsive Design** - Sidebar becomes horizontal on mobile
- **Gradient Backgrounds** - Smooth color transitions throughout
- **Card-based Feed** - Each blurt in a clean, elevated card

### Visual Enhancements
- **Vibrant Color Accents** - Green primary actions, orange interactions
- **Smooth Animations** - Scroll-based card reveals
- **Hover Effects** - Cards lift and show accent borders
- **Ripple Button Effects** - Material Design-style button feedback
- **Custom Scrollbars** - Themed scrollbar with green gradient

### Navigation
- **Icon-based Menu** - Clear visual navigation items
- **Active State Highlighting** - Current page is highlighted
- **User Info Display** - Shows logged-in user in sidebar footer
- **Quick Actions** - Easy access to create blurt, messages, etc.

## Installation

### 1. Theme is Already Created
The theme files are located in `themes/sidebar/`

### 2. Activate the Theme

**Via Database:**

```sql
-- Deactivate all themes
UPDATE themes SET active = FALSE;

-- Insert and activate sidebar theme
INSERT INTO themes (name, display_name, active)
VALUES ('sidebar', 'Sidebar Theme', TRUE)
ON CONFLICT (name) DO UPDATE SET active = TRUE;
```

**Alternatively, update existing theme:**

```sql
UPDATE themes SET active = FALSE WHERE active = TRUE;
UPDATE themes SET active = TRUE WHERE name = 'sidebar';
```

### 3. Clear Browser Cache

After activating, do a hard refresh in your browser:
- **Windows/Linux**: `Ctrl + Shift + R`
- **Mac**: `Cmd + Shift + R`

## Customization

### Changing Colors

Edit `themes/sidebar/css/style.css` and modify the CSS variables at the top:

```css
:root {
    /* Change primary color (currently green) */
    --color-primary: #10b981;

    /* Change accent color (currently orange) */
    --color-accent: #f97316;

    /* Change sidebar background */
    --color-sidebar-bg: #475569;

    /* Adjust any other colors */
}
```

### Modifying Sidebar Width

```css
:root {
    --sidebar-width: 260px; /* Change this value */
}
```

### Adding Custom Navigation Items

Edit `themes/sidebar/templates/partials/header.php`:

```php
<li>
    <a href="/your-page">
        <span class="sidebar-nav-icon">🎨</span>
        <span>Your Page</span>
    </a>
</li>
```

## Theme Components

### Files Structure

```
themes/sidebar/
├── theme.json                      # Theme metadata
├── README.md                       # This file
├── css/
│   └── style.css                   # All theme styles
├── js/
│   └── enhancements.js             # Theme animations & effects
└── templates/
    └── partials/
        ├── header.php              # Sidebar navigation
        └── footer.php              # Custom footer
```

### What's Included

**CSS:**
- Complete color scheme override
- Sidebar layout and positioning
- Card styles with gradients
- Button styles with hover effects
- Form styling
- Responsive breakpoints
- Custom scrollbar styling

**JavaScript:**
- Scroll-based animations for cards
- Active navigation highlighting
- Card hover animations
- Button ripple effects

**Templates:**
- Custom sidebar header with navigation
- Custom footer with theme branding

## Browser Support

- ✅ Chrome/Edge (latest)
- ✅ Firefox (latest)
- ✅ Safari (latest)
- ✅ Mobile browsers

## Responsive Breakpoints

- **Desktop**: Full sidebar on left (>768px)
- **Mobile**: Horizontal sidebar at top (≤768px)

## Tips

1. **Logo Customization**: Change the emoji in `sidebar-logo-icon` to any icon you prefer
2. **Gradients**: All gradients use CSS variables, easy to change
3. **Animations**: Disable animations by commenting out the JavaScript enhancements
4. **Sidebar Position**: CSS can be modified to place sidebar on the right instead

## Troubleshooting

**Sidebar not showing:**
- Clear browser cache
- Check that theme is activated in database
- Verify nginx has been reloaded

**Colors not applying:**
- Hard refresh browser (Ctrl+Shift+R)
- Check CSS file exists in `themes/sidebar/css/style.css`
- Verify nginx is serving theme assets from `/themes/` location

**Layout broken on mobile:**
- Check responsive CSS media queries
- Test with browser dev tools mobile view

## Credits

Created for Little Blog
Theme: Sidebar
Version: 1.0.0

---

Enjoy your colorful new theme! 🎨✨
