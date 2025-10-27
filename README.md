# Little Blog

A simple, fully-featured microblogging platform for posting public messages called "blurts." Built with vanilla PHP, PostgreSQL, and JavaScript - no frameworks required.

## Features

### Core Features
- **Single-User Posting**: One authenticated admin can post, edit, and delete blurts
- **Public Feed**: Anyone can view the chronological feed of blurts
- **No Character Limit**: Express yourself without constraints
- **REST API**: Full JSON API for programmatic access
- **Customizable Themes**: Template system with theme support
- **Responsive Design**: Works on desktop and mobile devices
- **Secure**: CSRF protection, password hashing, and secure session management

### Guest Interaction Features
- **Guest Replies**: Visitors can reply publicly to blurts using JWT-based passwordless authentication
- **Private Messaging**: Guests can send private messages to the admin
- **Email Integration**:
  - Admin receives email notifications for new replies and messages
  - Admin can reply to messages directly via email
  - Guests receive email notifications for admin replies
- **Nested Replies**: Support for threaded conversations on blurts
- **No Password Required**: Guests authenticate via email links (JWT tokens)

## Technology Stack

- **Backend**: PHP 8.0+ (vanilla, no frameworks)
- **Database**: PostgreSQL 13+
- **Frontend**: Vanilla JavaScript (ES6+)
- **Web Server**: Nginx
- **Styling**: Pure CSS3 with custom properties

## Requirements

- PHP 8.0 or higher
- PostgreSQL 13 or higher
- Nginx
- PHP extensions: pdo, pdo_pgsql

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd little-blog
```

### 2. Setup PostgreSQL Database

Create a new database and user:

```sql
CREATE DATABASE littleblog;
CREATE USER littleblog_user WITH PASSWORD 'your_secure_password';
GRANT ALL PRIVILEGES ON DATABASE littleblog TO littleblog_user;
```

Import the schema:

```bash
psql -U littleblog_user -d littleblog -f database/schema.sql
```

### 3. Configure Environment

Copy the example environment file:

```bash
cp .env.example .env
```

Edit `.env` and update with your configuration:

```env
# Database
DB_HOST=localhost
DB_PORT=5432
DB_NAME=littleblog
DB_USER=littleblog_user
DB_PASS=your_secure_password

# JWT Secret (generate a random string for production)
JWT_SECRET=your-super-secret-jwt-key-change-this

# Email Configuration
ADMIN_EMAIL=your-email@example.com
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME=Little Blog

# Optional: Email service for webhook
EMAIL_SERVICE=generic
```

### 4. Configure Nginx

Copy the Nginx configuration:

```bash
sudo cp nginx/site.conf /etc/nginx/sites-available/little-blog.conf
```

Edit the configuration file and update the `root` path to your installation directory.

Create a symlink to enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/little-blog.conf /etc/nginx/sites-enabled/
```

Test and reload Nginx:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

### 5. Set Permissions

Ensure the web server has read access to your files:

```bash
sudo chown -R www-data:www-data /path/to/little-blog
sudo chmod -R 755 /path/to/little-blog
```

### 6. Access the Application

Open your browser and navigate to:

```
http://localhost
```

## Default Credentials

The default admin user is created when you import the schema:

- **Username**: `admin`
- **Password**: `admin123`

**IMPORTANT**: Change this password immediately after first login!

## Usage

### Creating Blurts

1. Login with your admin credentials
2. Click "New Blurt" in the navigation
3. Write your message (no character limit)
4. Click "Post Blurt"

### Editing and Deleting

- Click on any blurt to view it in detail
- If you're logged in and own the blurt, you'll see Edit and Delete buttons
- Edits are tracked with timestamps

### Guest Replies

**Ultra-Seamless Flow:**
1. Navigate to any blurt
2. **Start typing your reply immediately** - no login required!
3. After you've typed a few words (~5+ characters), email field appears
4. Enter your email
5. If you're a returning guest, you're done - just click submit!
6. If you're new, a name field appears - enter your name
7. Submit - your reply is posted immediately!
8. Check your email for a login link to edit/delete your replies later

**For Admin:**
- Receive email notifications when guests reply to your blurts
- Click the link in the email to view the reply

**Note:** Email verification is not required for posting - messages and replies are accepted immediately to provide a seamless experience. The email link is sent for future authentication.

### Private Messaging

**Ultra-Seamless Flow for Guests:**
1. Visit `/messages/compose`
2. **Start typing your message immediately** - the textarea is ready!
3. After you've written ~10 characters, email field appears
4. Enter your email
5. If you're a returning guest, you're done - just click send!
6. If you're new, a name field appears - enter your name
7. Send - message is delivered immediately to admin!
8. Check your email for a login link to view replies

**For Admin:**
1. Check `/messages` for your inbox
2. View all conversations with unread counts
3. Reply directly on the website or via email
4. Email replies are automatically tracked to the conversation

**Email Reply Feature:**
When you receive an email notification for a message, simply hit "Reply" in your email client. Your reply will be automatically posted to the conversation thread!

**Key Benefit:** Guests don't need to wait for email verification to send messages or post replies - everything works immediately!

### API Usage

The platform includes a REST API at `/api/blurts.php`:

#### Get All Blurts

```bash
curl http://localhost/api/blurts.php
```

#### Get Single Blurt

```bash
curl http://localhost/api/blurts.php/123
```

#### Create Blurt (Requires Authentication)

```bash
curl -X POST http://localhost/api/blurts.php \
  -H "Content-Type: application/json" \
  -d '{"content": "Hello, world!"}'
```

#### Update Blurt (Requires Authentication & Ownership)

```bash
curl -X PUT http://localhost/api/blurts.php/123 \
  -H "Content-Type: application/json" \
  -d '{"content": "Updated content"}'
```

#### Delete Blurt (Requires Authentication & Ownership)

```bash
curl -X DELETE http://localhost/api/blurts.php/123
```

#### Reply API

**Get Replies for a Blurt:**
```bash
curl http://localhost/api/replies?blurt_id=123
```

**Post a Reply (Requires Guest JWT Token):**
```bash
curl -X POST http://localhost/api/replies \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"blurt_id": 123, "content": "Great post!"}'
```

**Update Reply:**
```bash
curl -X PUT http://localhost/api/replies/456 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"content": "Updated reply text"}'
```

**Delete Reply:**
```bash
curl -X DELETE http://localhost/api/replies/456 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

#### Message API

**Send Private Message (Guest):**
```bash
curl -X POST http://localhost/api/messages/send \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{"subject": "Hello", "content": "Your message here"}'
```

## Email Webhook Setup

To enable email replies, configure your email service to forward incoming emails to `/src/api/email-webhook.php`.

### Supported Services:

**SendGrid:**
1. Go to Settings > Inbound Parse
2. Add your domain and set webhook URL to: `https://yourdomain.com/api/email-webhook.php`

**Mailgun:**
1. Go to Receiving > Routes
2. Create a route for your email address
3. Forward to: `https://yourdomain.com/api/email-webhook.php`

**Postmark:**
1. Go to Servers > Inbound
2. Set webhook URL to: `https://yourdomain.com/api/email-webhook.php`

Set `EMAIL_SERVICE` in your `.env` to match your provider (sendgrid, mailgun, or postmark).

## Theme Customization

Themes are located in the `themes/` directory. To create a custom theme:

1. Copy the `themes/default` directory to `themes/your-theme-name`
2. Edit `theme.json` with your theme details
3. Customize CSS variables in your theme's templates
4. Update the database to activate your theme:

```sql
UPDATE themes SET active = FALSE;
INSERT INTO themes (name, display_name, active)
VALUES ('your-theme-name', 'Your Theme Name', TRUE);
```

## Project Structure

```
little-blog/
├── public/               # Web root
│   ├── index.php        # Main entry point
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript
│   └── assets/          # Images, fonts, etc.
├── src/
│   ├── config/          # Configuration files
│   ├── controllers/     # HTTP controllers
│   ├── models/          # Data models
│   ├── views/           # View templates
│   ├── core/            # Core classes (Router, Database, Auth, Template)
│   └── api/             # REST API endpoints
├── themes/              # Theme templates
│   └── default/         # Default theme
├── nginx/               # Nginx configuration
├── database/            # Database schema
└── .env.example         # Environment configuration template
```

## Security

- Passwords are hashed using bcrypt
- CSRF tokens protect form submissions
- Prepared statements prevent SQL injection
- Session cookies are HTTP-only
- XSS protection via output escaping
- Security headers configured in Nginx

## Development

### Error Logs

Logs are stored in `logs/error.log` (production) or displayed on screen (development).

### Environment Modes

Set `APP_ENV` in `.env`:

- `development`: Shows errors on screen
- `production`: Logs errors to file

## Troubleshooting

### Database Connection Issues

- Verify PostgreSQL is running: `sudo systemctl status postgresql`
- Check credentials in `.env`
- Ensure PostgreSQL is listening on the correct port

### Nginx 502 Bad Gateway

- Check PHP-FPM is running: `sudo systemctl status php8.1-fpm`
- Verify the socket path in `nginx/site.conf` matches your PHP-FPM configuration

### Permission Denied Errors

- Ensure web server user has read access to files
- Check that `.env` file exists and is readable

## License

MIT License - feel free to use and modify as needed.

## Contributing

This is a simple project designed for learning and personal use. Feel free to fork and customize for your needs!

## Support

For issues or questions, please open an issue on the repository.
