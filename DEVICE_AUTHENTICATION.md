# Device-Based Guest Authentication System

## Overview

This application uses a device-based authentication system for guest users. Guests authenticate once per device and maintain a permanent session via JWT tokens that never expire.

## Key Concepts

### Device Sessions
- Each device gets a unique, permanent JWT token
- Tokens are stored in localStorage on the client
- Tokens never expire - devices stay authenticated forever
- Each device tracks: user agent, IP address, last activity

### Guest Identities
- Multiple devices can share the same email address
- When devices verify their email, they link to a unified **Guest Identity**
- A Guest Identity represents one person across multiple devices
- Identities have: verified email, canonical name, linked devices

### Email Verification

Verification works differently based on email status:

#### 1. **New Email (Unique)**
- Device is verified immediately
- No email verification required
- Guest can start posting right away
- Guest Identity is created automatically

#### 2. **Existing Verified Email**
- Email is already verified by another device
- New device **must** verify to prevent impersonation
- Verification email is sent
- After verification, device links to existing identity

#### 3. **Existing Unverified Email**
- Email exists but no verified devices yet
- Verification is optional but recommended
- Devices share the same verification token
- Same verification link works on all devices

### Shared Verification Links

A unique feature of this system:

- One verification link can verify **multiple devices**
- Open the verification email on Device A → Device A is verified
- Open the same email on Device B → Device B is verified
- All verified devices automatically link to the same identity

## Database Schema

### `device_sessions`
Stores individual device authentication sessions.

```sql
CREATE TABLE device_sessions (
    id SERIAL PRIMARY KEY,
    device_token_hash VARCHAR(255) UNIQUE NOT NULL,
    guest_identity_id INTEGER REFERENCES guest_identities(id),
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

### `guest_identities`
Represents unified identity across verified devices.

```sql
CREATE TABLE guest_identities (
    id SERIAL PRIMARY KEY,
    verified_email VARCHAR(255) UNIQUE NOT NULL,
    canonical_name VARCHAR(100) NOT NULL,
    verification_token VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### `replies` and `messages`
Now reference `guest_identity_id` instead of individual devices.

```sql
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL,
    guest_identity_id INTEGER NOT NULL,  -- Unified identity
    device_session_id INTEGER,            -- Optional: which device posted
    content TEXT NOT NULL,
    parent_reply_id INTEGER,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    guest_identity_id INTEGER NOT NULL,  -- Unified identity
    device_session_id INTEGER,            -- Optional: which device sent
    from_guest BOOLEAN NOT NULL,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    email_message_id VARCHAR(255),
    parent_message_id INTEGER,
    read_at TIMESTAMP,
    created_at TIMESTAMP
);
```

## Authentication Flow

### First-Time Device Authentication

```
User visits /guest/auth
    ↓
Enter name + email
    ↓
System checks email status:
    ├─ New email?
    │   ├─ Create device session (verified=true)
    │   ├─ Create guest identity
    │   ├─ Link device to identity
    │   └─ Return token → User can post immediately
    │
    ├─ Email exists with verified device?
    │   ├─ Create device session (verified=false)
    │   ├─ Send verification email
    │   ├─ Return token (limited access)
    │   └─ User must verify before posting
    │
    └─ Email exists but unverified?
        ├─ Create device session (verified=false)
        ├─ Use/create shared verification token
        ├─ Send verification email
        └─ Return token (can post, but verification recommended)
```

### Email Verification Flow

```
User clicks verification link
    ↓
Link contains: verification_token + device_token (optional)
    ↓
System finds devices with this verification_token
    ↓
If device_token provided:
    └─ Verify ONLY that specific device
Otherwise:
    └─ Verify ALL devices with matching token
    ↓
Get or create guest_identity for this email
    ↓
Link verified device(s) to identity
    ↓
If all devices verified:
    └─ Clear verification_token from identity
```

### Returning User (Same Device)

```
User visits site
    ↓
Device token exists in localStorage?
    ├─ Yes: Auto-authenticate with stored token
    └─ No: Show /guest/auth form
```

## API Methods

### Guest Model (`src/models/Guest.php`)

```php
// Create or get device session
$result = $guest->createOrGetDeviceSession($name, $email);

// Verify token and get device info
$device = $guest->verifyToken($token);

// Verify email and link devices
$success = $guest->verifyEmailAndLinkDevice($verificationToken, $deviceToken);

// Get all devices for an email
$devices = $guest->getDevicesByEmail($email);

// Get all devices for an identity
$devices = $guest->getDevicesByIdentity($identityId);

// Revoke specific device
$guest->revokeDevice($tokenHash);

// Revoke all devices for an identity
$guest->revokeAllDevicesForIdentity($identityId);
```

### GuestIdentity Model (`src/models/GuestIdentity.php`)

```php
// Create new identity
$identityId = $identity->create($email, $name, $verificationToken);

// Get identity by email
$identity = $identity->getByEmail($email);

// Link device to identity
$identity->linkDevice($identityId, $deviceSessionId);

// Link all devices with email to identity
$identity->linkAllDevicesWithEmail($identityId, $email);

// Get all devices for identity
$devices = $identity->getDevices($identityId);
```

### GuestController (`src/controllers/GuestController.php`)

```php
// Get current guest device from request
$guest = GuestController::getCurrentGuest();

// Require any guest authentication
$guest = GuestController::requireGuestAuth();

// Require verified guest (email verified)
$guest = GuestController::requireVerifiedGuest();
```

## JWT Token Structure

Tokens never expire and contain:

```json
{
  "email": "user@example.com",
  "name": "John Doe",
  "type": "guest",
  "device_id": "unique-device-identifier",
  "issued_at": 1234567890,
  "iat": 1234567890
}
```

Note: No `exp` (expiration) claim. Tokens are permanent.

## Client-Side Implementation

### Device Token Storage (localStorage)

```javascript
// Store device token after authentication
localStorage.setItem('guest_device_token', data.device_token);

// Retrieve and use in requests
const token = localStorage.getItem('guest_device_token');

fetch('/api/endpoint', {
    headers: {
        'Authorization': 'Bearer ' + token
    }
});

// Clear token (logout)
localStorage.removeItem('guest_device_token');
```

### Auto-Authentication on Page Load

The guest auth page checks for existing tokens:

```javascript
window.addEventListener('DOMContentLoaded', function() {
    const deviceToken = localStorage.getItem('guest_device_token');
    if (deviceToken) {
        // Validate token, redirect if valid
        // Clear if invalid
    }
});
```

## Security Considerations

### Impersonation Protection
- New devices using verified emails MUST verify
- Prevents someone from claiming another person's email

### Token Storage
- Tokens are hashed (SHA-256) in database
- Full tokens only sent to client, never logged

### Shared Verification Links
- Designed for user convenience (verify on multiple devices)
- Each device still gets unique session token
- Verification link can be used multiple times safely

### No Expiration
- Tokens never expire for user convenience
- Admins can revoke specific devices or entire identities
- Activity tracking shows last active timestamp

## Migration from Old System

Run the migration script:

```bash
psql -U username -d database_name -f database/migrations/002_device_sessions_identity_system.sql
```

**Warning**: This migration:
- Drops `guests` and `guest_sessions` tables
- Drops `replies` and `messages` tables
- Creates new schema with `device_sessions` and `guest_identities`
- No backward compatibility - clean break

## Benefits of This System

1. **User Convenience**
   - Authenticate once per device, never again
   - No passwords to remember
   - No session timeouts

2. **Multi-Device Support**
   - Use phone, laptop, tablet independently
   - Each device maintains its own session
   - All devices share unified identity when verified

3. **Flexible Verification**
   - New users get instant access
   - Existing users must verify new devices
   - One verification link works on all devices

4. **Identity Linking**
   - Posts/replies from all devices show same identity
   - Consistent name and email across devices
   - Easy to track user activity across devices

5. **Security**
   - Impersonation protection via email verification
   - Per-device revocation capability
   - Activity tracking and audit trail

## Troubleshooting

### User Can't Post
- Check if `email_verified` is true in `device_sessions`
- Check if device is linked to `guest_identity`
- Verify device token is valid and not revoked

### Verification Link Not Working
- Check if `verification_token` exists in database
- Verify token hasn't been cleared after successful verification
- Check email delivery logs

### Multiple Identities for Same Email
- Should not happen if system is working correctly
- `verified_email` has UNIQUE constraint in `guest_identities`
- Check for database constraint violations

## Future Enhancements

Potential improvements to consider:

- **Session Management UI**: Let users view/revoke their devices
- **Push Notifications**: Alert on new device login
- **Device Nicknames**: Let users name their devices
- **Activity Monitoring**: Show recent activity per device
- **Suspicious Activity Detection**: Flag unusual login patterns
