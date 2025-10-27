<?php
$pageTitle = 'Guest Access';
?>

<div class="guest-auth-page">
    <h2>Guest Access</h2>

    <p>Enter your name and email to get started. We'll send you a secure login link.</p>

    <form id="guest-auth-form" class="guest-auth-form">
        <div class="form-group">
            <label for="name" class="form-label">Your Name</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-input"
                required
                placeholder="John Doe"
            >
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Your Email</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-input"
                required
                placeholder="you@example.com"
            >
            <p class="form-hint">We'll never share your email. No password required!</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Get Login Link</button>
        </div>

        <div id="auth-message" class="mt-1"></div>
    </form>

    <div class="info-box mt-2">
        <h3>Why no password?</h3>
        <p>We use passwordless authentication with JWT tokens. Simply enter your email, and we'll send you a secure link to access the site. Your identity is verified through your email.</p>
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
    submitBtn.textContent = 'Sending...';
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
        messageDiv.innerHTML = '<div class="message message-error">An error occurred. Please try again.</div>';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Get Login Link';
    }
});
</script>
