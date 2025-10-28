# Unified Device-Based Authentication System

## Overview

This application uses a unified device-based authentication system for both **guests** and **admins**. All users authenticate via email verification and maintain permanent device sessions via JWT tokens that never expire.

## Key Architectural Changes

### Before (Old System)
- **Guests:** Device-based JWT authentication
- **Admins:** Username/password + PHP sessions
- **Separate:** `guest_identities` and `users` tables

### After (Current System)
- **Guests & Admins:** Both use device-based JWT authentication
- **Unified:** Single `identities` table with `is_admin` flag
- **No passwords:** All authentication via email verification
- **Consistent:** Same device session mechanism for everyone

---

## Database Schema

### `identities` (formerly `guest_identities`)
Unified identity table for both guests and admins.

```sql
CREATE TABLE identities (
    id SERIAL PRIMARY KEY,
    verified_email VARCHAR(255) UNIQUE NOT NULL,
    canonical_name VARCHAR(100) NOT NULL,
    verification_token VARCHAR(255),
    is_admin BOOLEAN DEFAULT FALSE NOT NULL,  -- NEW: Admin flag
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Key Points:**
- `is_admin = TRUE` → Admin identity
- `is_admin = FALSE` → Guest identity
- Admins and guests share the same identity structure

### `device_sessions`
Stores individual device authentication sessions (unchanged structure, renamed foreign key).

```sql
CREATE TABLE device_sessions (
    id SERIAL PRIMARY KEY,
    device_token_hash VARCHAR(255) UNIQUE NOT NULL,
    identity_id INTEGER REFERENCES identities(id),  -- Renamed from guest_identity_id
    device_fingerprint TEXT,
    ip_address VARCHAR(45),
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    language VARCHAR(5) DEFAULT 'en',
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### `replies` and `messages`
Now reference `identity_id` instead of `guest_identity_id`.

```sql
-- Updated foreign key column names
ALTER TABLE replies RENAME COLUMN guest_identity_id TO identity_id;
ALTER TABLE messages RENAME COLUMN guest_identity_id TO identity_id;
```

---

## Guest Authentication

### Guest Flow (Unchanged from Before)

Guests use the same device-based authentication as before:

#### **New Email (Unique)**
```
Guest enters name + email
  ↓
Email is new/unique
  ↓
Create verified device session immediately
Create guest identity (is_admin=FALSE)
Link device to identity
  ↓
Guest can post right away
```

#### **Existing Verified Email**
```
Guest enters name + email
  ↓
Email exists with verified device
  ↓
Create unverified device session
Send verification email (impersonation protection)
  ↓
Guest must verify before posting
```

#### **Existing Unverified Email**
```
Guest enters name + email
  ↓
Email exists but unverified
  ↓
Create device session with shared verification token
Send verification email (optional)
  ↓
Guest can verify on any device with same link
```

### Guest API Methods

```php
// Guest Model
$guest = new Guest();
$result = $guest->createOrGetDeviceSession($name, $email);
$device = $guest->verifyToken($token);
$guest->verifyEmailAndLinkDevice($verificationToken, $deviceToken);

// GuestController
$guest = GuestController::getCurrentGuest();
$guest = GuestController::requireGuestAuth();
$guest = GuestController::requireVerifiedGuest();
```

---

## Admin Authentication

### Admin Flow (NEW - Device-Based)

Admins now use the same device-based system as guests, with **required email verification** for security.

#### **Admin Device Authentication**
```
Admin visits /admin/auth
  ↓
Enters admin email
  ↓
System checks if admin identity exists (is_admin=TRUE)
  ↓
IF admin email found:
  ├─ Create unverified device session
  ├─ Send verification email (REQUIRED for security)
  └─ Admin MUST verify before accessing admin features
IF admin email NOT found:
  └─ Error: "Admin account not found"
  ↓
Admin clicks verification link
  ↓
Device verified and linked to admin identity
  ↓
Device token stored in localStorage
  ↓
Subsequent visits: auto-authenticate via device token
```

#### **Key Differences from Guest Authentication:**
1. **Always requires verification:** Admin devices MUST verify for security (no auto-verify)
2. **Admin-only emails:** Email must exist in `identities` with `is_admin=TRUE`
3. **Separate token storage:** `admin_device_token` in localStorage (vs `guest_device_token`)
4. **Different routes:** `/admin/auth` instead of `/guest/auth`

### Admin API Methods

```php
// AdminAuth Class (NEW)
$admin = AdminAuth::getCurrentAdmin();
$admin = AdminAuth::requireAdminAuth();
$admin = AdminAuth::requireAdminApiAuth();
$isAdmin = AdminAuth::isAdmin();

// Identity Model
$identityId = $identity->createAdmin($email, $name, $verificationToken);
$admins = $identity->getAllAdmins();
$isAdmin = $identity->isAdmin($identityId);
$identity->promoteToAdmin($identityId);
$identity->demoteFromAdmin($identityId);
```

---

## Admin Management

Admins can create and manage other admin accounts.

### Creating New Admins

```php
// AdminController
POST /admin/create
{
    "name": "New Admin Name",
    "email": "newadmin@example.com"
}

→ Creates admin identity (is_admin=TRUE, unverified)
→ Sends invitation email with verification link
→ New admin must verify before accessing admin features
```

### Managing Admins

**Available Operations:**
- **List all admins:** `GET /admin/manage`
- **Create admin:** `POST /admin/create`
- **Revoke admin privileges:** `POST /admin/revoke/:id` (converts to regular guest)
- **Delete admin:** `POST /admin/delete/:id` (cannot delete last admin)
- **View admin devices:** `GET /admin/devices`
- **Revoke device:** `POST /admin/devices/revoke/:id`

**Protection Rules:**
- Cannot revoke own admin privileges
- Cannot delete own admin account
- Cannot delete the last admin
- Cannot revoke current device

---

## First-Time Installation

The system includes a built-in installer for creating the first admin account.

### Installation Flow

```
User visits /install
  ↓
Check: Does .installed file exist?
  ├─ Yes: Redirect to /admin/auth with error
  └─ No: Continue
  ↓
Check: Does any admin exist in database?
  ├─ Yes: Create .installed file, redirect
  └─ No: Show installer form
  ↓
Admin enters: Name + Email
  ↓
Create admin identity (is_admin=TRUE, unverified)
Generate verification token
Send verification email
Create .installed file
  ↓
Show: "Admin account created! Check your email to verify."
  ↓
Admin clicks verification link
  ↓
Device verified → Can access admin panel
```

### Installation Security

- **One-time only:** After first admin is created, installer is disabled
- **File lock:** Creates `.installed` file to prevent re-runs
- **Database check:** Verifies no admin exists before allowing setup
- **No bypass:** Cannot access installer after installation complete

### Installer Files

- **Controller:** `src/controllers/InstallerController.php`
- **View:** `src/views/installer/setup.php`
- **Routes:** `/install` (GET/POST), `/api/install/status` (GET)
- **Lock file:** `.installed` (created in project root)

---

## Authentication Routes

### Admin Routes
```php
// Authentication
GET  /admin/auth              → Show admin email login form
POST /admin/authenticate      → Send verification email
GET  /admin/verify           → Verify admin device
GET  /logout                 → Logout (clear localStorage)

// Management
GET  /admin/manage           → Admin dashboard
GET  /admin/create           → Create new admin form
POST /admin/create           → Process new admin creation
GET  /admin/devices          → View/manage admin devices
POST /admin/revoke/:id       → Revoke admin privileges
POST /admin/delete/:id       → Delete admin identity
POST /admin/devices/revoke/:id → Revoke specific device
```

### Guest Routes (Unchanged)
```php
GET  /guest/auth             → Show guest auth form
POST /guest/authenticate     → Process guest authentication
GET  /guest/verify           → Verify guest email
```

### Installer Routes
```php
GET  /install                → Show installer form
POST /install                → Process installation
GET  /api/install/status     → Check installation status
```

---

## JWT Token Structure

Tokens never expire and contain:

### Guest Token
```json
{
  "email": "guest@example.com",
  "name": "Guest Name",
  "type": "guest",
  "device_id": "unique-device-identifier",
  "issued_at": 1234567890,
  "iat": 1234567890
}
```

### Admin Token
```json
{
  "email": "admin@example.com",
  "name": "Admin Name",
  "type": "admin",
  "device_id": "unique-device-identifier",
  "issued_at": 1234567890,
  "iat": 1234567890
}
```

**Note:** No `exp` (expiration) claim. Tokens are permanent for both guests and admins.

---

## Client-Side Implementation

### Device Token Storage

**Separate localStorage keys for guests and admins:**

```javascript
// Guest token
localStorage.setItem('guest_device_token', token);
const guestToken = localStorage.getItem('guest_device_token');

// Admin token
localStorage.setItem('admin_device_token', token);
const adminToken = localStorage.getItem('admin_device_token');
```

### Auto-Authentication

Both admin and guest pages check for existing tokens:

```javascript
window.addEventListener('DOMContentLoaded', function() {
    const token = localStorage.getItem('admin_device_token'); // or guest_device_token
    if (token) {
        // Validate token, redirect if valid
        // Clear if invalid
    }
});
```

### Including Tokens in Requests

```javascript
fetch('/api/endpoint', {
    headers: {
        'Authorization': 'Bearer ' + token
    }
});
```

---

## Email Templates

### Admin Email Templates (NEW)

1. **admin-verification.php**
   - Sent when admin device needs verification
   - Required for security
   - Can be used on multiple devices

2. **new-admin-invite.php**
   - Sent when new admin account is created
   - Welcome message with verification link
   - Explains device-based authentication

### Guest Email Templates (Existing)

1. **device-verification.php**
   - Sent for guest device verification
   - Shared verification link support

2. **guest-auth-link.php** (legacy, may be deprecated)

---

## Migration from Old System

### Running the Migration

```bash
# Step 1: Run device sessions migration (if not already done)
psql -U username -d database -f database/migrations/002_device_sessions_identity_system.sql

# Step 2: Run unified authentication migration
psql -U username -d database -f database/migrations/003_unify_admin_guest_authentication.sql
```

### Migration Steps

1. **Drops `users` table** (old admin table)
2. **Renames `guest_identities` → `identities`**
3. **Adds `is_admin` flag** to identities table
4. **Updates foreign keys** in device_sessions, replies, messages
5. **Creates new indexes** for admin queries

### Breaking Changes

⚠️ **No backward compatibility:**
- Old admin accounts are deleted (must use installer)
- No username/password authentication
- No PHP session-based auth
- `/login` route removed (use `/admin/auth`)

### Post-Migration Steps

1. Run the installer at `/install` to create first admin
2. Admin verifies email to access admin panel
3. Admin can create additional admins via `/admin/create`

---

## Code Files Changed

### New Files Created
- `src/core/AdminAuth.php` - Admin authentication class
- `src/controllers/AdminController.php` - Admin management
- `src/controllers/InstallerController.php` - First-time setup
- `src/models/Identity.php` - Unified identity model (renamed)
- `src/views/admin/auth.php` - Admin login page
- `src/views/admin/verified.php` - Admin verification success
- `src/views/installer/setup.php` - Installation form
- `src/views/auth/logout.php` - Logout page
- `src/views/emails/admin-verification.php` - Admin verification email
- `src/views/emails/new-admin-invite.php` - Admin invitation email
- `database/migrations/003_unify_admin_guest_authentication.sql` - Migration

### Files Modified
- `src/controllers/AuthController.php` - Removed password auth, added admin email auth
- `src/controllers/BlurtController.php` - Use AdminAuth instead of Auth
- `src/controllers/MessageController.php` - Use AdminAuth instead of Auth
- `src/models/Guest.php` - Use Identity instead of GuestIdentity
- `src/models/Reply.php` - Use identity_id instead of guest_identity_id
- `src/models/Message.php` - Use identity_id instead of guest_identity_id
- `src/core/Email.php` - Added admin email methods
- `public/index.php` - Updated routes

### Files Deleted
- `src/core/Auth.php` - Old session-based authentication (deleted)
- `src/models/GuestIdentity.php` - Renamed to Identity.php

---

## Security Considerations

### Admin Security

1. **Required email verification:** Admins MUST verify all devices
2. **No auto-verify:** Even new admin emails require verification
3. **Email-only authentication:** No passwords to compromise
4. **Device revocation:** Admins can revoke compromised devices
5. **Last admin protection:** Cannot delete the last admin

### Guest Security

1. **Impersonation protection:** Existing verified emails require verification
2. **Shared verification links:** Secure for user convenience
3. **Per-device tokens:** Each device has unique session
4. **Activity tracking:** Last active timestamp per device

### General Security

1. **JWT signing:** HS256 HMAC with secret key
2. **Token hashing:** Tokens hashed in database (SHA-256)
3. **No expiration:** Permanent sessions (can be revoked)
4. **Device fingerprinting:** User agent + IP tracking
5. **Installation lock:** Installer can only run once

---

## Troubleshooting

### Admin Cannot Access Admin Panel
- Check if email exists in `identities` with `is_admin=TRUE`
- Check if device is verified (`email_verified=TRUE` in `device_sessions`)
- Check if device token is stored in localStorage (`admin_device_token`)
- Verify device is linked to identity (`identity_id` not null)

### Installer Won't Run
- Check if `.installed` file exists in project root (delete to re-run)
- Check if any admin exists in database
- Verify database connection

### Verification Link Not Working
- Check if `verification_token` exists in database
- Verify token hasn't been cleared after successful verification
- Check email delivery logs

### Multiple Identities for Same Email
- Should not happen with UNIQUE constraint on `verified_email`
- Check for database constraint violations
- Verify migration ran successfully

---

## Future Enhancements

Potential improvements to consider:

- **Session Management UI:** Let users view/revoke their devices (partially implemented)
- **Push Notifications:** Alert on new device login
- **Device Nicknames:** Let users name their devices
- **Activity Monitoring:** Enhanced recent activity dashboard
- **Suspicious Activity Detection:** Flag unusual login patterns
- **2FA Support:** Optional two-factor authentication for admins
- **API Key Authentication:** Alternative to device tokens for programmatic access

---

## Summary

**The unified authentication system provides:**

✅ **Consistency:** Same authentication mechanism for guests and admins
✅ **Security:** Required email verification for admins, impersonation protection for guests
✅ **Convenience:** One-time device setup, permanent sessions
✅ **Multi-device:** Support for multiple devices per identity
✅ **No passwords:** Email-based authentication only
✅ **Unified identity:** Single identity across verified devices
✅ **Easy management:** Simple admin dashboard for user management
✅ **Self-service installer:** First-time setup without manual database edits

**Key Principle:** Admins are just "special guests" with elevated privileges (is_admin=TRUE flag)
