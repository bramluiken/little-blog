<?php
$pageTitle = $this->trans('admin_auth.login_title');
?>

<div class="admin-auth-page">
    <h2><?= $this->trans('admin_auth.login_title') ?></h2>

    <?php if (isset($installed) && $installed): ?>
        <div class="message message-success">
            <strong><?= $this->trans('admin_auth.install_complete') ?></strong> <?= $this->trans('admin_auth.install_complete_msg') ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="message message-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p><?= $this->trans('admin_auth.enter_email_msg') ?></p>

    <form id="admin-auth-form" class="admin-auth-form">
        <div class="form-group">
            <label for="email" class="form-label"><?= $this->trans('admin_auth.email_label') ?></label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-input"
                required
                placeholder="<?= $this->trans('admin_auth.email_placeholder') ?>"
                autocomplete="email"
            >
            <p class="form-hint"><?= $this->trans('admin_auth.hint_verification') ?></p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $this->trans('admin_auth.send_link_button') ?></button>
        </div>

        <div id="auth-message" class="mt-1"></div>
    </form>

    <div class="info-box mt-2">
        <h3><?= $this->trans('admin_auth.device_auth_title') ?></h3>
        <p><strong><?= $this->trans('common.security') ?>:</strong> <?= $this->trans('admin_auth.security_note') ?></p>
        <ul style="margin-left: 1.5rem; font-size: 0.9rem;">
            <li><?= $this->trans('admin_auth.feature_onetime') ?></li>
            <li><?= $this->trans('admin_auth.feature_required') ?></li>
            <li><?= $this->trans('admin_auth.feature_multidevice') ?></li>
            <li><?= $this->trans('admin_auth.feature_nopassword') ?></li>
        </ul>
    </div>

    <p class="mt-2" style="text-align: center;">
        <a href="/guest/auth"><?= $this->trans('admin_auth.guest_login_link') ?></a> |
        <a href="/"><?= $this->trans('admin_auth.back_home_link') ?></a>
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
    submitBtn.textContent = '<?= $this->trans('admin_auth.sending_button') ?>';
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
                messageDiv.innerHTML += '<div class="message message-warning"><strong><?= $this->trans('admin_auth.verification_required') ?>:</strong> <?= $this->trans('admin_auth.check_email_verify') ?></div>';
            }

            form.reset();
        } else {
            messageDiv.innerHTML = '<div class="message message-error">' + data.message + '</div>';
        }
    } catch (error) {
        messageDiv.innerHTML = '<div class="message message-error"><?= $this->trans('admin_auth.error_occurred') ?></div>';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = '<?= $this->trans('admin_auth.send_link_button') ?>';
    }
});
</script>
