<?php
$pageTitle = $this->trans('guest.auth_title');
?>

<div class="guest-auth-page">
    <h2><?= $this->trans('guest.auth_title') ?></h2>

    <p><?= $this->trans('auth.passwordless_info') ?></p>

    <form id="guest-auth-form" class="guest-auth-form">
        <div class="form-group">
            <label for="name" class="form-label"><?= $this->trans('guest.name_label') ?></label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-input"
                required
                placeholder="<?= $this->trans('guest.name_placeholder') ?>"
            >
        </div>

        <div class="form-group">
            <label for="email" class="form-label"><?= $this->trans('guest.email_label') ?></label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-input"
                required
                placeholder="<?= $this->trans('guest.email_placeholder') ?>"
            >
            <p class="form-hint"><?= $this->trans('auth.passwordless_info') ?></p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $this->trans('guest.submit_button') ?></button>
        </div>

        <div id="auth-message" class="mt-1"></div>
    </form>

    <div class="info-box mt-2">
        <h3><?= $this->trans('auth.why_no_password') ?></h3>
        <p><?= $this->trans('auth.passwordless_info') ?></p>

        <h4 style="margin-top: 1rem;">How device authentication works:</h4>
        <ul style="margin-left: 1.5rem; font-size: 0.9rem;">
            <li><strong>New email:</strong> You can start posting immediately (verified automatically)</li>
            <li><strong>Existing email:</strong> Check your email for a verification link</li>
            <li><strong>Multiple devices:</strong> Use the same verification link on all your devices</li>
            <li><strong>One-time setup:</strong> Each device remembers your session forever</li>
        </ul>
    </div>
</div>

<script>
// Check if device token already exists in localStorage
window.addEventListener('DOMContentLoaded', function() {
    const deviceToken = localStorage.getItem('guest_device_token');
    if (deviceToken) {
        // Try to validate existing device token
        fetch('/api/validate-device-token', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + deviceToken
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.valid) {
                // Device already authenticated - redirect to home
                window.location.href = '/?guest_token=' + encodeURIComponent(deviceToken);
            }
        })
        .catch(err => {
            // Token invalid or expired, clear it
            localStorage.removeItem('guest_device_token');
        });
    }
});

document.getElementById('guest-auth-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const messageDiv = document.getElementById('auth-message');

    const name = form.name.value;
    const email = form.email.value;

    submitBtn.disabled = true;
    submitBtn.textContent = '<?= $this->trans('form.loading') ?>';
    messageDiv.innerHTML = '';

    try {
        const response = await fetch('/guest/authenticate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ name, email })
        });

        const data = await response.json();

        if (data.success) {
            // Store device token in localStorage for persistent authentication
            if (data.device_token) {
                localStorage.setItem('guest_device_token', data.device_token);
            }

            messageDiv.innerHTML = '<div class="message message-success">' + data.message + '</div>';

            // If email is verified immediately, redirect to home
            if (data.email_verified && !data.requires_verification) {
                setTimeout(() => {
                    window.location.href = '/?guest_token=' + encodeURIComponent(data.device_token);
                }, 1500);
            } else if (data.requires_verification) {
                messageDiv.innerHTML += '<div class="message message-warning">You must verify this device before posting.</div>';
            }

            form.reset();
        } else {
            messageDiv.innerHTML = '<div class="message message-error">' + data.message + '</div>';
        }
    } catch (error) {
        messageDiv.innerHTML = '<div class="message message-error"><?= $this->trans('error.general') ?></div>';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = '<?= $this->trans('guest.submit_button') ?>';
    }
});
</script>
