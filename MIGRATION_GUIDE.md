# Migration Guide: Unified Authentication System

This guide will help you migrate from the old authentication system to the new unified device-based authentication.

## ⚠️ Important Warning

**This is a breaking change with no backward compatibility:**

- All existing admin accounts will be deleted
- Username/password authentication is removed
- Admin must re-authenticate via email verification
- `/login` route no longer exists

**Before migrating, ensure you:**
1. Have database backups
2. Have access to admin email for verification
3. Are prepared to run the installer

---

## Migration Steps

### Step 1: Backup Your Database

```bash
# PostgreSQL backup
pg_dump -U username database_name > backup_before_migration.sql

# Or use your preferred backup method
```

### Step 2: Run Migration Scripts

Run the migrations in order:

```bash
# Navigate to project directory
cd /path/to/little-blog

# Run device sessions migration (if not already done)
psql -U username -d database_name -f database/migrations/002_device_sessions_identity_system.sql

# Run unified authentication migration
psql -U username -d database_name -f database/migrations/003_unify_admin_guest_authentication.sql
```

**What the migrations do:**
- Drop `users` table (old admin system)
- Rename `guest_identities` → `identities`
- Add `is_admin` flag to identities
- Update foreign key references across all tables
- Create new indexes for performance

### Step 3: Clear Old Session Data (Optional)

```bash
# If you're using file-based sessions
rm -rf /tmp/sess_*

# Or clear Redis/Memcached if used
```

### Step 4: Update Environment Variables (Optional)

Check your `.env` file and ensure these are set:

```env
# Email settings (required for verification emails)
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME=Your Site Name
ADMIN_EMAIL=admin@yourdomain.com

# JWT secret (should already be set)
JWT_SECRET=your-secret-key-here

# App URL (for email links)
APP_URL=https://yourdomain.com
```

### Step 5: Run the Installer

1. **Navigate to installer:**
   ```
   http://yourdomain.com/install
   ```

2. **Enter admin details:**
   - Admin Name: Your full name
   - Admin Email: Valid email you have access to

3. **Check your email:**
   - You'll receive an admin invitation email
   - Click the verification link

4. **Verify your device:**
   - Opens verification page
   - Device token stored in localStorage
   - You're now logged in as admin

5. **Access admin panel:**
   ```
   http://yourdomain.com/admin/manage
   ```

### Step 6: Create Additional Admins (Optional)

If you need multiple admins:

1. Go to `/admin/create`
2. Enter new admin's name and email
3. They'll receive an invitation email
4. They verify their device to gain access

---

## Post-Migration Checklist

- [ ] Migration scripts completed without errors
- [ ] First admin account created via installer
- [ ] Admin email received and device verified
- [ ] Can access admin panel at `/admin/manage`
- [ ] Old `/login` route redirects correctly (or returns 404)
- [ ] Guest authentication still works
- [ ] Existing guest accounts still accessible
- [ ] Email sending is working correctly

---

## Troubleshooting

### Problem: Cannot access installer

**Symptom:** `/install` redirects or shows "Already installed"

**Solutions:**
1. Delete `.installed` file in project root
2. Manually delete any admin identities from database:
   ```sql
   DELETE FROM identities WHERE is_admin = TRUE;
   DELETE FROM device_sessions WHERE email IN (SELECT verified_email FROM identities WHERE is_admin = TRUE);
   ```
3. Try accessing `/install` again

### Problem: Migration script fails

**Symptom:** Database errors during migration

**Solutions:**
1. Check PostgreSQL logs for specific error
2. Verify you have permission to alter tables
3. Ensure no active connections to tables being dropped
4. Restore from backup and try again

### Problem: Verification email not received

**Symptom:** Admin cannot verify device

**Solutions:**
1. Check spam/junk folder
2. Verify email settings in `.env`
3. Check server email logs
4. Test email sending:
   ```php
   mail('your@email.com', 'Test', 'Testing email from Little Blog');
   ```
5. Manually verify device in database (emergency only):
   ```sql
   UPDATE device_sessions
   SET email_verified = TRUE,
       identity_id = (SELECT id FROM identities WHERE verified_email = 'admin@email.com')
   WHERE email = 'admin@email.com';
   ```

### Problem: Old admin links still reference `/login`

**Symptom:** Bookmarks or links go to non-existent `/login`

**Solutions:**
1. Update bookmarks to `/admin/auth`
2. Add redirect in web server config:
   ```nginx
   # Nginx
   location /login {
       return 301 /admin/auth;
   }
   ```
   ```apache
   # Apache
   Redirect 301 /login /admin/auth
   ```

### Problem: Controllers still use old Auth class

**Symptom:** PHP errors about Auth class not found

**Solutions:**
1. Ensure all controller files were updated
2. Manually check for `Auth::getInstance()` references:
   ```bash
   grep -r "Auth::getInstance" src/controllers/
   ```
3. Replace with `AdminAuth::` methods:
   ```php
   // Old
   $this->auth->requireAuth();

   // New
   AdminAuth::requireAdminAuth();
   ```

---

## Rollback Procedure

If you need to rollback to the old system:

### Step 1: Restore Database Backup

```bash
# PostgreSQL restore
psql -U username -d database_name < backup_before_migration.sql
```

### Step 2: Restore Old Code Files

```bash
# If using git
git checkout HEAD~1  # or specific commit before migration

# If not using git, restore from backup
```

### Step 3: Clear Application Cache

```bash
# Clear any opcode cache
php -r "opcache_reset();"

# Restart PHP-FPM if applicable
systemctl restart php-fpm
```

---

## Key Differences: Old vs New

| Feature | Old System | New System |
|---------|-----------|------------|
| **Admin Auth** | Username/password | Email verification |
| **Admin Storage** | PHP sessions | JWT + localStorage |
| **Admin Table** | `users` table | `identities` with `is_admin=TRUE` |
| **Guest Table** | `guest_identities` | `identities` with `is_admin=FALSE` |
| **Session Expiry** | Configurable | Never (permanent) |
| **Multi-device** | Single session | Multiple devices supported |
| **First Setup** | Manual SQL | Web-based installer |
| **Password Reset** | Required | Not applicable (no passwords) |
| **CSRF Protection** | Session-based tokens | JWT signature |

---

## Benefits of New System

✅ **Unified:** Same authentication for guests and admins
✅ **Passwordless:** No passwords to remember or compromise
✅ **Multi-device:** Use admin panel on phone, laptop, tablet
✅ **Persistent:** Sessions never expire
✅ **Easy setup:** Web-based installer
✅ **Secure:** Email verification required for admins
✅ **Flexible:** Easy to add/remove admin privileges
✅ **Consistent:** Same API patterns for guest and admin auth

---

## Need Help?

If you encounter issues during migration:

1. **Check logs:**
   - PostgreSQL logs: `/var/log/postgresql/`
   - PHP logs: `/var/log/php-fpm/error.log` or check `php.ini` error_log setting
   - Web server logs: `/var/log/nginx/error.log` or `/var/log/apache2/error.log`

2. **Verify database state:**
   ```sql
   -- Check if identities table exists
   SELECT * FROM information_schema.tables WHERE table_name = 'identities';

   -- Check if admin exists
   SELECT * FROM identities WHERE is_admin = TRUE;

   -- Check device sessions
   SELECT * FROM device_sessions WHERE email_verified = TRUE;
   ```

3. **Test email functionality:**
   ```bash
   echo "Test email body" | mail -s "Test Subject" your@email.com
   ```

4. **Check filesystem permissions:**
   ```bash
   # Ensure web server can write .installed file
   ls -la /path/to/little-blog/.installed

   # Should be writable by web server user (www-data, nginx, apache, etc.)
   chown www-data:www-data /path/to/little-blog/
   ```

---

## Migration Complete!

Once migration is complete and you've verified everything works:

1. **Remove old login views** (if desired):
   ```bash
   rm src/views/auth/login.php  # Old password login form
   ```

2. **Update documentation links:**
   - Update any internal docs that reference `/login`
   - Update README with new authentication info

3. **Inform your users:**
   - If you have existing admins, let them know they need to use the installer
   - Share the new `/admin/auth` URL

4. **Monitor logs:**
   - Watch for authentication errors in the first few days
   - Check email delivery rates

Congratulations! You're now running the unified device-based authentication system! 🎉
