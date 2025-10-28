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
    </div>
</div>

<script>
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
            messageDiv.innerHTML = '<div class="message message-success">' + data.message + '</div>';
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
