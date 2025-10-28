# Security Improvements - Guest Authentication

## Problem: Guest Impersonation Vulnerability

The original system had critical security flaws that allowed attackers to impersonate guests:

### Vulnerabilities Identified

**1. Email Enumeration**
- API endpoint `/api/guest/check` revealed if an email was registered
- Returned guest name: `{"exists": true, "name": "John Doe"}`
- Attackers could enumerate all registered emails

**2. No Email Ownership Verification**
- Knowing someone's email = instant impersonation
- No proof of email ownership required
- Tokens issued without verification

**3. Persistent Impersonation**
- Tokens stored in localStorage indefinitely
- Attacker could impersonate guest across sessions

## Solution: Three-Layered Security

### Option 1: Email Verification (Magic Links)

**Implementation:**
- Every reply submission triggers email verification
- Magic link sent to guest's email with JWT token
- Token valid for authentication after email click
- Both new AND existing guests must verify

**Files Modified:**
- [src/api/replies-seamless.php](src/api/replies-seamless.php#L111-L116)

```php
// Always send verification email (both new and existing guests)
$emailService->sendGuestAuthLink([
    'id' => $guestId,
    'name' => $guestName,
    'email' => $email
], $token);
```

**User Flow:**
1. Guest submits reply with content + email + name
2. Reply stored in database
3. Email sent with magic link
4. Guest clicks link → Fully authenticated
5. Can now see and manage their reply

### Option 2: Rate Limiting

**Implementation:**
- New `RateLimit` class with file-based storage
- Limits per IP address:
  - **5 reply submissions per minute**
  - 10 email checks per hour (now moot since endpoint disabled)
- HTTP 429 response when exceeded
- Automatic cleanup of old rate limit files

**Files Created:**
- [src/core/RateLimit.php](src/core/RateLimit.php)

**Features:**
- `check($action, $ip, $maxAttempts, $windowSeconds)` - Check if action allowed
- `getRemaining($action, $ip)` - Get remaining attempts
- `getResetTime($action, $ip)` - Get seconds until reset
- `clear($action, $ip)` - Clear rate limit (admin use)
- `getClientIp()` - Get IP with proxy header support

**Usage Example:**
```php
$rateLimit = new RateLimit();
$clientIp = RateLimit::getClientIp();

if (!$rateLimit->check('reply_submit', $clientIp, 5, 60)) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'message' => 'Too many attempts. Try again in 1 minute.'
    ]);
    exit;
}
```

### Option 3: Email Enumeration Prevention

**Implementation:**
- Disabled `/api/guest/check` endpoint (HTTP 410 Gone)
- API never reveals if email exists in system
- Generic response for all submissions: "Check your email"
- Same message for new and existing guests

**Files Modified:**
- [src/api/guest-check.php](src/api/guest-check.php) - Disabled entirely
- [public/js/reply-form.js](public/js/reply-form.js#L65-L66) - Removed email checking

**Before (Vulnerable):**
```json
// Existing guest
{"exists": true, "name": "John Doe", "token": "..."}

// New guest
{"exists": false}
```

**After (Secure):**
```json
// All guests (no difference)
{
  "success": true,
  "message": "Reply submitted! Check your email to verify.",
  "requiresVerification": true
}
```

## Security Benefits

### ✅ Prevents Email Enumeration
- Attackers cannot discover which emails are registered
- No information leakage about user existence
- All responses are identical

### ✅ Requires Email Ownership Proof
- Must have access to email account to authenticate
- Magic link provides cryptographic proof
- No password needed (passwordless authentication)

### ✅ Prevents Automated Abuse
- Rate limiting stops brute force attempts
- 5 replies per minute per IP
- Automatic throttling of suspicious activity

### ✅ Multi-Device Security
- Each verification creates new session
- Old sessions remain valid (no disruption)
- Session management UI can show active devices

## Updated User Flow

### First-Time Guest

1. **Write Reply**
   - Enters content in textarea
   - No authentication required yet

2. **Provide Email**
   - Enters email address
   - System doesn't reveal if email exists

3. **Provide Name**
   - Always required (even for returning guests)
   - Prevents enumeration via name pre-fill

4. **Email Verification**
   - Receives magic link via email
   - Clicks link to verify ownership
   - Reply becomes visible after verification

5. **Authenticated**
   - Token stored in localStorage
   - Next reply: Shows "Replying as: [Name]"
   - No email/name required next time

### Returning Guest (Same Browser)

1. **Write Reply**
   - Shows "Replying as: John Doe" immediately
   - Token from localStorage used

2. **Submit**
   - Reply posted instantly
   - No email verification required (already authenticated)

### Returning Guest (New Browser/Device)

1. **Write Reply**
   - No stored token on new device

2. **Provide Email + Name**
   - Must re-verify on new device
   - Receives magic link

3. **Click Link**
   - New session created for this device
   - Old device sessions remain valid

## Rate Limiting Details

### Storage Location
`/var/www/bramluiken.nl/storage/ratelimit/`

### File Format
```json
{
  "attempts": [1738012345, 1738012367, 1738012389]
}
```

### Cleanup
- Automatic cleanup on 1% of requests
- Files older than 24 hours deleted
- No database required

### Configuration

| Action | Max Attempts | Time Window |
|--------|-------------|-------------|
| reply_submit | 5 | 60 seconds |
| email_check | 10 | 3600 seconds |

## Deployment

### Files Deployed
1. `src/core/RateLimit.php` - Rate limiting class
2. `src/api/replies-seamless.php` - Updated with verification + rate limiting
3. `src/api/guest-check.php` - Disabled (HTTP 410)
4. `public/js/reply-form.js` - Updated flow for verification

### Directories Created
```bash
mkdir -p /var/www/bramluiken.nl/storage/ratelimit
chmod 755 /var/www/bramluiken.nl/storage
chmod 755 /var/www/bramluiken.nl/storage/ratelimit
chown www-data:www-data /var/www/bramluiken.nl/storage/ratelimit
```

## Testing Checklist

- [ ] Rate limiting triggers at 6th attempt in 60 seconds
- [ ] `/api/guest/check` returns HTTP 410
- [ ] New guest receives verification email
- [ ] Existing guest receives verification email (even if known)
- [ ] Magic link authenticates guest successfully
- [ ] Token stored in localStorage after verification
- [ ] Authenticated guest sees name immediately on next reply
- [ ] Multiple devices can be authenticated simultaneously
- [ ] Generic messages don't reveal email existence

## Future Enhancements

### Suggested Additions

**1. Session Management UI**
```
- Show guests their active sessions
- Display: Device, IP, Last Active
- Allow revoking individual sessions
- Email alerts for new device logins
```

**2. Token Expiration**
```
- Magic links expire after 15 minutes
- Session tokens expire after 30 days inactivity
- Automatic cleanup of stale sessions
```

**3. CAPTCHA**
```
- Add reCAPTCHA to reply form
- Triggered after rate limit warning
- Prevents automated bots
```

**4. IP Reputation**
```
- Track IPs with suspicious behavior
- Stricter limits for bad actors
- Whitelist trusted IPs
```

**5. Audit Logging**
```
- Log all authentication attempts
- Track failed verifications
- Alert on patterns of abuse
```

## Compliance

This implementation follows security best practices:

- ✅ **OWASP**: No user enumeration
- ✅ **GDPR**: No unnecessary data exposure
- ✅ **Passwordless**: Reduces credential theft risk
- ✅ **Rate Limiting**: Prevents abuse
- ✅ **Multi-Factor**: Email acts as second factor

## Support

For security issues, contact: admin@bramluiken.nl

Do not publicly disclose vulnerabilities. Report privately first.
