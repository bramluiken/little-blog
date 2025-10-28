<?php
$pageTitle = 'Admin Login';
?>

<div class="admin-auth-page">
    <h2>Admin Login</h2>

    <?php if (isset($installed) && $installed): ?>
        <div class="message message-success">
            <strong>Installation Complete!</strong> Enter your admin email below to receive a verification link.
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="message message-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>Enter your admin email address to receive a device verification link.</p>

    <form id="admin-auth-form" class="admin-auth-form">
        <div class="form-group">
            <label for="email" class="form-label">Admin Email</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-input"
                required
                placeholder="admin@example.com"
                autocomplete="email"
            >
            <p class="form-hint">You will receive a verification link via email to authenticate this device.</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Send Verification Link</button>
        </div>

        <div id="auth-message" class="mt-1"></div>
    </form>

    <div class="info-box mt-2">
        <h3>Device-Based Admin Authentication</h3>
        <p><strong>Security:</strong> Admin devices must always verify via email for security.</p>
        <ul style="margin-left: 1.5rem; font-size: 0.9rem;">
            <li><strong>One-time per device:</strong> Authenticate once, device remembers forever</li>
            <li><strong>Email verification required:</strong> All admin devices must verify for security</li>
            <li><strong>Multi-device support:</strong> Use the same verification link on multiple devices</li>
            <li><strong>No passwords:</strong> Passwordless authentication via email</li>
        </ul>
    </div>

    <p class="mt-2" style="text-align: center;">
        <a href="/guest/auth">Guest Login</a> |
        <a href="/">Back to Home</a>
    </p>
</div>

<script>
// Check if admin device token already exists in localStorage
window.addEventListener('DOMContentLoaded', function() {
    const deviceToken = localStorage.getItem('admin_device_token');
    if (deviceToken) {
        // Try to validate existing device token
        fetch('/api/validate-admin-token', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + deviceToken
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.valid) {
                // Device already authenticated - redirect to admin panel
                window.location.href = '/admin/manage';
            }
        })
        .catch(err => {
            // Token invalid or expired, clear it
            localStorage.removeItem('admin_device_token');
        });
    }
});

document.getElementById('admin-auth-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const messageDiv = document.getElementById('auth-message');

    const email = form.email.value;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';
    messageDiv.innerHTML = '';

    try {
        const response = await fetch('/admin/authenticate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ email })
        });

        const data = await response.json();

        if (data.success) {
            // Store admin device token in localStorage
            if (data.device_token) {
                localStorage.setItem('admin_device_token', data.device_token);
            }

            messageDiv.innerHTML = '<div class="message message-success">' + data.message + '</div>';

            if (data.requires_verification) {
                messageDiv.innerHTML += '<div class="message message-warning"><strong>Verification Required:</strong> Check your email to verify this admin device before accessing admin features.</div>';
            }

            form.reset();
        } else {
            messageDiv.innerHTML = '<div class="message message-error">' + data.message + '</div>';
        }
    } catch (error) {
        messageDiv.innerHTML = '<div class="message message-error">An error occurred. Please try again.</div>';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Verification Link';
    }
});
</script>
