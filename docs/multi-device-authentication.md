# Multi-Device Guest Authentication

## Problem
The previous JWT authentication system stored only **one** `jwt_token_hash` per guest in the `guests` table. This meant:

- When a guest logged in on Device A, they received Token A
- When the same guest logged in on Device B, Token B **overwrote** Token A in the database
- Device A's session was immediately invalidated
- **Guests could only be authenticated on ONE device at a time**

## Solution
Implemented a **session-based architecture** using a new `guest_sessions` table that stores multiple JWT token hashes per guest.

### Database Changes

#### New Table: `guest_sessions`
```sql
CREATE TABLE guest_sessions (
    id SERIAL PRIMARY KEY,
    guest_id INTEGER NOT NULL REFERENCES guests(id) ON DELETE CASCADE,
    jwt_token_hash VARCHAR(255) UNIQUE NOT NULL,
    user_agent TEXT,
    ip_address VARCHAR(45),
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Key Features:**
- Multiple rows per `guest_id` = multiple concurrent sessions
- Tracks `user_agent` and `ip_address` for security auditing
- `last_active_at` timestamp for session cleanup
- Unique constraint on `jwt_token_hash` prevents duplicate sessions

### Code Changes

#### Guest.php Model Updates

**1. `createOrGet()` - Creates new sessions for existing guests**
```php
if ($existing) {
    // Create a new session for existing guest
    $token = $this->createSession($existing['id']);
    return [...];
}
```

**2. `verifyToken()` - Checks sessions table instead of guests table**
```php
$session = $this->db->queryOne(
    "SELECT gs.*, g.*
     FROM guest_sessions gs
     JOIN guests g ON gs.guest_id = g.id
     WHERE gs.jwt_token_hash = :jwt_token_hash",
    [':jwt_token_hash' => $tokenHash]
);
```

**3. `refreshToken()` - Creates new session instead of overwriting**
```php
public function refreshToken($guestId) {
    return $this->createSession($guestId); // New session, not update
}
```

**4. New Methods Added:**
- `createSession($guestId)` - Generate and store new JWT token
- `storeSession($guestId, $tokenHash)` - Insert session into database
- `updateSessionActivity($tokenHash)` - Update last_active_at timestamp
- `revokeSession($tokenHash)` - Delete specific session
- `revokeAllSessions($guestId)` - Delete all sessions for a guest
- `getSessions($guestId)` - List all active sessions

### Backwards Compatibility

The system includes a **migration fallback** in `verifyToken()`:

```php
if (!$session) {
    // Fallback: Check old jwt_token_hash column
    $guest = $this->db->queryOne(
        "SELECT * FROM guests WHERE jwt_token_hash = :jwt_token_hash",
        [':jwt_token_hash' => $tokenHash]
    );

    if ($guest) {
        // Migrate old token to sessions table
        $this->storeSession($guest['id'], $tokenHash);
        return $guest;
    }
}
```

This ensures existing JWT tokens continue working during the transition period.

## How It Works Now

### Scenario: Guest logs in on multiple devices

1. **Device A (Phone):**
   - Guest enters email → receives Token A
   - Token A stored in localStorage
   - Session 1 created in `guest_sessions` table

2. **Device B (Laptop):**
   - Guest enters same email → receives Token B (different token!)
   - Token B stored in localStorage
   - Session 2 created in `guest_sessions` table

3. **Both devices remain authenticated:**
   - Device A uses Token A → `verifyToken()` finds Session 1 → ✅ Valid
   - Device B uses Token B → `verifyToken()` finds Session 2 → ✅ Valid

### Session Management

**Activity Tracking:**
- Every API request updates `last_active_at` for that session
- Enables "last seen" features and stale session cleanup

**Session Revocation:**
```php
// Logout from current device
$guestModel->revokeSession($currentTokenHash);

// Logout from all devices (security breach response)
$guestModel->revokeAllSessions($guestId);
```

**Session Cleanup:**
```sql
-- Optional: Delete sessions inactive for 30+ days
SELECT cleanup_old_guest_sessions();
```

## Security Benefits

1. **Session Visibility** - Admin can see all active sessions per guest
2. **Selective Revocation** - Can terminate individual sessions without affecting others
3. **Audit Trail** - User agent and IP address logged for each session
4. **Automatic Cleanup** - Function to purge stale sessions

## Migration Path

1. ✅ Created migration: `database/migrations/001_add_guest_sessions.sql`
2. ✅ Updated `Guest.php` model with session methods
3. ✅ Ran migration on production database
4. ✅ Backwards compatibility ensures no downtime

## Future Enhancements

- **Session Dashboard** - UI for guests to view/revoke their active sessions
- **Push Notifications** - Alert guests when new device logs in
- **Session Limits** - Maximum N concurrent sessions per guest
- **Device Fingerprinting** - More accurate device identification
- **Suspicious Activity Detection** - Flag unusual login patterns

## Testing Checklist

- [ ] Guest logs in on Device A → receives token, session created
- [ ] Same guest logs in on Device B → receives different token, new session created
- [ ] Device A can still post replies (Token A valid)
- [ ] Device B can still post replies (Token B valid)
- [ ] Logout on Device A → only Device A's session revoked
- [ ] Device B remains authenticated after Device A logout
- [ ] Old JWT tokens (pre-migration) still work via fallback
- [ ] Session activity timestamps update on each request
