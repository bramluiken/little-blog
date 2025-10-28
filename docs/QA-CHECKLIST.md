# Little Blog - Quality Assurance Checklist

## Pre-Deployment Checklist

### Configuration
- [ ] `.env` file configured with production values
- [ ] `APP_ENV=production` set
- [ ] `JWT_SECRET` is strong and unique
- [ ] Database credentials are secure
- [ ] Admin email is correct
- [ ] Mail settings configured

### Security
- [ ] Nginx security headers enabled
- [ ] Rate limiting configured
- [ ] HTTPS/SSL certificate installed (production)
- [ ] `.env` file not publicly accessible
- [ ] Database not publicly accessible
- [ ] File permissions set correctly (755 for directories, 644 for files)
- [ ] `.installed` file created (after first install)

### Database
- [ ] Schema imported successfully
- [ ] All indexes created
- [ ] Triggers functioning
- [ ] Themes table populated (`php scripts/init-themes.php`)
- [ ] Database backups configured

### Performance
- [ ] PHP opcache enabled
- [ ] Nginx gzip compression enabled
- [ ] Static file caching configured
- [ ] Database connection pooling (if applicable)

---

## Browser Testing

### Chrome/Chromium
- [ ] Admin login flow
- [ ] Guest reply flow
- [ ] Private messaging
- [ ] Language switching
- [ ] Theme display
- [ ] Mobile responsive view
- [ ] Console errors checked
- [ ] Network tab reviewed

### Firefox
- [ ] Admin login flow
- [ ] Guest reply flow
- [ ] Private messaging
- [ ] Language switching
- [ ] Theme display
- [ ] Mobile responsive view
- [ ] Console errors checked

### Safari
- [ ] Admin login flow
- [ ] Guest reply flow
- [ ] Private messaging
- [ ] Language switching
- [ ] Theme display
- [ ] Mobile responsive view (iOS)
- [ ] Console errors checked

### Edge
- [ ] Basic functionality test
- [ ] No major visual issues
- [ ] Form submissions work

---

## Functional Testing

### Installation Flow
- [ ] Navigate to `/install`
- [ ] Installer appears if no admin exists
- [ ] Cannot access installer if `.installed` file exists
- [ ] Admin account creation works
- [ ] Verification email sent
- [ ] Email verification link works
- [ ] Redirects to admin panel after verification

### Admin Authentication
- [ ] Navigate to `/admin/auth`
- [ ] Email input validates
- [ ] Verification email sent
- [ ] Device token stored in localStorage
- [ ] Token persists across page reloads
- [ ] Can authenticate multiple devices
- [ ] Logout clears token

### Admin Features
- [ ] Create blurt
- [ ] Edit blurt
- [ ] Delete blurt
- [ ] View blurts list
- [ ] Reply to own blurts
- [ ] Manage other admins
- [ ] Create new admin accounts
- [ ] View device sessions
- [ ] Revoke device sessions

### Guest Flow
- [ ] View blurts as guest
- [ ] Reply to blurt (new email - auto-verified)
- [ ] Reply to blurt (existing email - requires verification)
- [ ] Edit own reply (after authentication)
- [ ] Delete own reply (after authentication)
- [ ] Send private message to admin
- [ ] View reply to message

### Multi-Language
- [ ] Switch language via dropdown
- [ ] Language persists across pages
- [ ] All UI strings translated (English)
- [ ] All UI strings translated (Dutch)
- [ ] Admin pages translated
- [ ] Guest pages translated
- [ ] Email templates translated

### Theme System
- [ ] Default theme displays correctly
- [ ] Dark theme displays correctly
- [ ] Sidebar theme displays correctly
- [ ] Theme switch persists
- [ ] CSS variables work
- [ ] Custom theme can be added

---

## Device Testing

### Desktop
- [ ] 1920x1080 resolution
- [ ] 1366x768 resolution
- [ ] 2560x1440 resolution (2K)
- [ ] 3840x2160 resolution (4K)
- [ ] Zoomed in (150%, 200%)
- [ ] Zoomed out (75%, 50%)

### Tablet
- [ ] iPad (1024x768)
- [ ] iPad Pro (1366x1024)
- [ ] Android tablet (various sizes)
- [ ] Landscape orientation
- [ ] Portrait orientation
- [ ] Touch interactions work

### Mobile
- [ ] iPhone (375x667) - iPhone SE
- [ ] iPhone (390x844) - iPhone 12/13
- [ ] iPhone (430x932) - iPhone 14 Pro Max
- [ ] Android phone (360x640)
- [ ] Android phone (412x915)
- [ ] Touch interactions work
- [ ] Form inputs accessible
- [ ] No horizontal scrolling

---

## Performance Testing

### Page Load Times
- [ ] Home page loads < 1 second
- [ ] Blurt detail page loads < 1 second
- [ ] Admin pages load < 1.5 seconds
- [ ] API responses < 500ms

### Database Queries
- [ ] No N+1 query problems
- [ ] Indexes being used (check EXPLAIN)
- [ ] Connection pooling working
- [ ] Query count per page reasonable

### Asset Loading
- [ ] CSS minified (production)
- [ ] JS files loading quickly
- [ ] Images optimized
- [ ] Fonts loading efficiently
- [ ] No render-blocking resources

---

## Security Testing

### Authentication
- [ ] Cannot access admin pages without auth
- [ ] JWT tokens validated properly
- [ ] Token expiration works (if implemented)
- [ ] Device revocation works
- [ ] Cannot impersonate other users

### Input Validation
- [ ] XSS prevention working
- [ ] SQL injection prevented
- [ ] CSRF tokens on all forms
- [ ] File upload validation (if applicable)
- [ ] Email validation working
- [ ] Proper error messages (no stack traces)

### Rate Limiting
- [ ] Login endpoints rate limited
- [ ] API endpoints rate limited
- [ ] Cannot brute force passwords/tokens
- [ ] Rate limit headers present

### Headers
- [ ] X-Frame-Options present
- [ ] X-Content-Type-Options present
- [ ] Content-Security-Policy present
- [ ] Referrer-Policy present
- [ ] Permissions-Policy present
- [ ] No sensitive info in headers

---

## Accessibility Testing

### Keyboard Navigation
- [ ] Can tab through all interactive elements
- [ ] Focus states visible
- [ ] Can submit forms with Enter
- [ ] Can navigate without mouse
- [ ] Escape closes modals/dialogs
- [ ] Arrow keys work where appropriate

### Screen Readers
- [ ] Alt text on images
- [ ] Form labels associated
- [ ] ARIA labels where needed
- [ ] Semantic HTML used
- [ ] Heading hierarchy correct
- [ ] Skip links present (if applicable)

### Visual
- [ ] Color contrast ratio ≥ 4.5:1
- [ ] Text resizable up to 200%
- [ ] No text in images
- [ ] Error messages clear
- [ ] Focus indicators visible

---

## Email Testing

### Delivery
- [ ] Admin verification email sent
- [ ] Guest verification email sent
- [ ] Message notification email sent
- [ ] Reply notification email sent
- [ ] Emails not in spam folder

### Content
- [ ] Subject lines clear
- [ ] Body text readable
- [ ] Links work correctly
- [ ] Unsubscribe link (if applicable)
- [ ] Branding consistent
- [ ] Mobile-friendly HTML

### Clients
- [ ] Gmail (web)
- [ ] Outlook (web)
- [ ] Apple Mail
- [ ] Thunderbird
- [ ] Mobile email apps

---

## Error Handling

### User Errors
- [ ] Invalid email format
- [ ] Empty required fields
- [ ] Duplicate submissions
- [ ] Network timeouts
- [ ] Browser back button
- [ ] Session expired

### System Errors
- [ ] Database connection failure
- [ ] Email delivery failure
- [ ] File not found (404)
- [ ] Server error (500)
- [ ] Permission denied (403)
- [ ] Graceful degradation

---

## Edge Cases

- [ ] Empty database (no blurts)
- [ ] Very long blurt content
- [ ] Special characters in content
- [ ] Emoji in content
- [ ] Multiple simultaneous logins
- [ ] Concurrent edits
- [ ] Slow network conditions
- [ ] JavaScript disabled
- [ ] Cookies disabled
- [ ] Ad blockers enabled

---

## Final Checks

- [ ] All console errors fixed
- [ ] All console warnings reviewed
- [ ] No dead code remaining
- [ ] Comments are helpful
- [ ] README is accurate
- [ ] Documentation is complete
- [ ] Backup strategy in place
- [ ] Monitoring configured
- [ ] Error logging working
- [ ] Analytics configured (if applicable)

---

## Sign-Off

**Tested By:** _______________
**Date:** _______________
**Version:** _______________
**Notes:** _______________

**Ready for Production:** [ ] Yes [ ] No

---

## Post-Deployment Verification

- [ ] Site accessible at production URL
- [ ] SSL certificate valid
- [ ] DNS configured correctly
- [ ] Emails sending from production
- [ ] Database backup automated
- [ ] Monitoring alerts working
- [ ] Error logging to correct location
- [ ] Performance acceptable
- [ ] Security scan passed
- [ ] Admin can login
- [ ] Guest flow works
