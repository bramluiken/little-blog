# Little Blog

A beautifully simple, fully-featured microblogging platform. Built with vanilla PHP, PostgreSQL, and JavaScript - no frameworks required.

## Philosophy

**Intentionally Simple** - Every feature exists for a clear reason. The code is readable, the architecture is straightforward, and deployment is effortless.

## Features

### Core
- **Single-Admin Posting** - Admins can post, edit, and delete blurts
- **Public Feed** - Anyone can view the chronological feed
- **No Character Limit** - Express yourself without constraints
- **Multi-Language** - Full support for English and Dutch, easily extensible
- **Responsive Design** - Perfect on desktop and mobile
- **Multiple Themes** - Customizable template system
- **REST API** - Full JSON API for programmatic access

### Guest Interaction
- **Seamless Replies** - Guests can reply to blurts instantly (no signup required)
- **Private Messaging** - Direct messages to the admin
- **Email Integration** - Notifications and email-based replies
- **Passwordless Auth** - JWT-based device authentication via email
- **Multi-Device Support** - Use the same identity across devices
- **Nested Conversations** - Threaded reply support

### Admin Features
- **Device-Based Auth** - No passwords, email verification only
- **Multi-Admin Support** - Create and manage multiple admin accounts
- **Admin Dashboard** - Manage admins, devices, and content
- **Self-Service Installer** - Easy first-time setup
- **Device Management** - View and revoke device sessions

## Quick Start

### Requirements

- PHP 8.0+
- PostgreSQL 13+
- Nginx (or Apache with mod_rewrite)
- PHP extensions: `pdo`, `pdo_pgsql`

### Installation

```bash
# 1. Clone and navigate
git clone <repository-url>
cd little-blog

# 2. Create database
createdb littleblog
psql littleblog < database/schema.sql

# 3. Configure environment
cp .env.example .env
# Edit .env with your settings

# 4. Set up web server
# See nginx/site.conf for example configuration

# 5. Visit /install in your browser
# Create your first admin account
```

### Configuration

Edit `.env` with your settings:

```env
# Application
APP_ENV=development
APP_URL=http://localhost

# Database
DB_HOST=localhost
DB_PORT=5432
DB_NAME=littleblog
DB_USER=littleblog_user
DB_PASS=your_secure_password

# JWT Secret (generate a random string)
JWT_SECRET=your-super-secret-jwt-key-change-this

# Email
ADMIN_EMAIL=admin@example.com
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=Little Blog
```

## Usage

### First-Time Setup

1. Visit `http://your-domain/install`
2. Enter admin name and email
3. Check your email for verification link
4. Click the link to verify your device
5. You're now logged in as admin!

### Creating Blurts

1. Visit `/admin/auth` to login (if not already logged in)
2. Click "New Blurt"
3. Write your message
4. Click "Post Blurt"

### Guest Replies

**Ultra-Seamless Flow:**

1. Navigate to any blurt
2. Start typing your reply immediately
3. Enter email when prompted
4. If returning guest: Submit immediately
5. If new guest: Enter name, then submit
6. Reply is posted instantly!
7. Check email for authentication link

### Private Messages

**For Guests:**

1. Visit `/messages/compose`
2. Start writing your message
3. Enter email and name when prompted
4. Message delivered immediately to admin

**For Admin:**

1. Check `/messages` for inbox
2. View conversations with unread counts
3. Reply via web or email (email replies auto-tracked)

### Managing Admins

Visit `/admin/manage` to:

- Create new admin accounts
- View all admins and their devices
- Revoke admin privileges
- Delete admin accounts
- Manage device sessions

## Multi-Language Support

### Switching Languages

Use the language dropdown in the header. Language preference is:

- Stored in session
- Persisted to database for authenticated users
- Auto-detected from browser settings

### Adding a New Language

1. Create `src/translations/{locale}.php`:

```php
<?php
return [
    'nav' => [
        'home' => 'Home',
        'new_blurt' => 'New Blurt',
        // ...
    ],
    // ... other sections
];
```

2. Update `src/config/app.php`:

```php
define('AVAILABLE_LOCALES', ['en', 'nl', 'es']); // Add locale
define('LOCALE_NAMES', [
    'en' => 'English',
    'nl' => 'Nederlands',
    'es' => 'Español', // Add language name
]);
```

3. Language automatically appears in selector

### Using Translations

In PHP templates:

```php
<?= $this->trans('nav.home') ?>
<?= $this->trans('nav.hello', ['name' => $username]) ?>
<?= $this->transChoice('reply.replies', $count) ?>
<?= $this->timeAgo($timestamp) ?>
```

In JavaScript:

```javascript
const text = language.trans('reply.posting');
const msg = language.trans('nav.hello', { name: 'John' });
const locale = language.getLocale(); // 'en' or 'nl'
```

## Theme System

### Using Themes

Themes are filesystem-based. The database only tracks the active theme.

#### Activating a Theme

```bash
# Via script (recommended)
php scripts/init-themes.php

# Via SQL
psql littleblog -c "UPDATE themes SET active = FALSE; UPDATE themes SET active = TRUE WHERE name = 'theme-name';"
```

#### Creating a Theme

1. Create directory:

```bash
mkdir themes/my-theme
```

2. Add `theme.json`:

```json
{
    "name": "my-theme",
    "display_name": "My Theme",
    "version": "1.0.0",
    "author": "Your Name",
    "description": "A beautiful theme"
}
```

3. Add styles:

```bash
mkdir themes/my-theme/css
# Create CSS file
```

4. Sync:

```bash
php scripts/init-themes.php
```

Theme structure:

```
themes/my-theme/
├── theme.json       # Required: metadata
├── css/
│   └── style.css    # Theme styles
├── js/
│   └── custom.js    # Optional: JavaScript
└── templates/       # Optional: template overrides
```

## Authentication System

### How It Works

Little Blog uses unified device-based authentication:

- **No Passwords** - All authentication via email verification
- **Device Tokens** - JWT tokens stored in localStorage
- **Never Expire** - Permanent sessions (manually revocable)
- **Multi-Device** - Same identity across devices
- **Unified** - Guests and admins use the same system

### Guest Authentication

- **New emails:** Auto-verified, instant posting
- **Existing verified emails:** Must verify (impersonation protection)
- **Existing unverified emails:** Optional verification

### Admin Authentication

- **Always requires verification** for security
- Device token stored separately from guest token
- Admin-specific routes and permissions
- Can create and manage other admins

### Device Management

Admins can:

- View all their devices at `/admin/devices`
- Revoke compromised devices
- Manage other admin accounts
- Track device activity

## API

### Blurts API

```bash
# Get all blurts
curl http://localhost/api/blurts.php

# Get single blurt
curl http://localhost/api/blurts.php/123

# Create blurt (requires admin auth)
curl -X POST http://localhost/api/blurts.php \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{"content": "Hello, world!"}'

# Update blurt
curl -X PUT http://localhost/api/blurts.php/123 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{"content": "Updated content"}'

# Delete blurt
curl -X DELETE http://localhost/api/blurts.php/123 \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### Replies API

```bash
# Get replies for a blurt
curl http://localhost/api/replies?blurt_id=123

# Post reply (requires guest JWT)
curl -X POST http://localhost/api/replies \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"blurt_id": 123, "content": "Great post!"}'

# Update reply
curl -X PUT http://localhost/api/replies/456 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"content": "Updated"}'

# Delete reply
curl -X DELETE http://localhost/api/replies/456 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### Messages API

```bash
# Send private message (guest)
curl -X POST http://localhost/api/messages/send \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"subject": "Hello", "content": "Message"}'
```

## Email Webhook Setup

To enable email replies, configure your email service:

**SendGrid:**
1. Settings > Inbound Parse
2. Set webhook: `https://yourdomain.com/api/email-webhook.php`

**Mailgun:**
1. Receiving > Routes
2. Forward to: `https://yourdomain.com/api/email-webhook.php`

**Postmark:**
1. Servers > Inbound
2. Set webhook: `https://yourdomain.com/api/email-webhook.php`

Set `EMAIL_SERVICE` in `.env` to match your provider.

## Project Structure

```
little-blog/
├── public/              # Web root
│   ├── index.php       # Main entry point
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript
│   └── assets/         # Images, fonts
├── src/
│   ├── config/         # Configuration
│   ├── controllers/    # HTTP controllers
│   ├── models/         # Data models
│   ├── views/          # View templates
│   ├── core/           # Core classes
│   ├── api/            # REST API endpoints
│   └── translations/   # Language files
├── themes/             # Theme templates
│   ├── default/        # Default theme
│   ├── dark/           # Dark theme
│   └── sidebar/        # Sidebar theme
├── database/           # Database schema
├── nginx/              # Web server config
└── .env                # Environment config
```

## Security

- **JWT Signing** - HMAC-SHA256
- **Token Hashing** - SHA-256 in database
- **CSRF Protection** - Tokens on all forms
- **Prepared Statements** - SQL injection prevention
- **HTTP-Only Cookies** - XSS protection
- **Input Validation** - Sanitization everywhere
- **Security Headers** - Configured in nginx
- **Rate Limiting** - API endpoint protection

## Development

### Error Logging

Set `APP_ENV` in `.env`:

- `development` - Errors shown on screen
- `production` - Errors logged to `logs/error.log`

### Helper Scripts

```bash
# Initialize themes from filesystem
php scripts/init-themes.php

# Test database connection
php -r "require 'src/core/Database.php'; Database::getInstance();"
```

### Code Style

- PSR-12 coding standard
- Clear, descriptive variable names
- DocBlocks for all public methods
- Comments explain "why", not "what"

## Troubleshooting

### Database Connection Issues

```bash
# Check PostgreSQL status
sudo systemctl status postgresql

# Verify credentials
psql -U littleblog_user -d littleblog -c "SELECT 1"
```

### Nginx 502 Bad Gateway

```bash
# Check PHP-FPM status
sudo systemctl status php8.1-fpm

# Verify socket path matches PHP-FPM config
grep "listen =" /etc/php/8.1/fpm/pool.d/www.conf
```

### Installer Won't Run

- Check if `.installed` file exists (delete to re-run)
- Verify no admin accounts exist in database
- Check database connection

### Translations Not Showing

- Verify translation key exists in `src/translations/{locale}.php`
- Check `AVAILABLE_LOCALES` in `src/config/app.php`
- Clear session and reload

### Theme Not Showing

```bash
# Verify theme exists
ls -la themes/

# Check theme.json is valid
cat themes/my-theme/theme.json | python -m json.tool

# Re-sync themes
php scripts/init-themes.php

# Check active theme
psql littleblog -c "SELECT * FROM themes WHERE active = TRUE;"
```

## Deployment

For production deployment instructions, including:
- Server configuration
- SSL/TLS setup
- Performance optimization
- Backup strategies
- Monitoring

See [DEPLOYMENT.md](DEPLOYMENT.md) (coming soon)

## Performance Tips

- Use PostgreSQL connection pooling
- Enable opcache in production
- Configure nginx caching for static assets
- Use CDN for public assets
- Enable gzip compression
- Set appropriate cache headers

## License

MIT License - feel free to use and modify as needed.

## Contributing

This is a simple project designed for learning and personal use. Feel free to fork and customize!

## Support

For issues or questions, please open an issue on the repository.

---

**Built with PHP, PostgreSQL, and love for simplicity.**
