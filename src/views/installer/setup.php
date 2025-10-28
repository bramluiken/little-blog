<?php
$pageTitle = 'Install Little Blog';
?>

<div class="installer-page">
    <h1>Welcome to Little Blog</h1>
    <p class="subtitle">Let's set up your first admin account</p>

    <div class="installer-container">
        <form id="installer-form" class="installer-form">
            <div class="form-group">
                <label for="name" class="form-label">Your Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-input"
                    required
                    placeholder="Admin Name"
                    autocomplete="name"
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
                    placeholder="admin@example.com"
                    autocomplete="email"
                >
                <p class="form-hint">You'll receive a verification email to complete setup.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create Admin Account</button>
            </div>

            <div id="install-message" class="mt-1"></div>
        </form>

        <div class="info-box mt-2">
            <h3>What happens next?</h3>
            <ol>
                <li>We'll create your admin account</li>
                <li>You'll receive a verification email</li>
                <li>Click the link to verify your device</li>
                <li>Start creating content!</li>
            </ol>

            <p style="margin-top: 1rem;"><strong>Note:</strong> This installer can only run once. After setup, use the admin login page to authenticate.</p>
        </div>
    </div>
</div>

<style>
.installer-page {
    max-width: 600px;
    margin: 2rem auto;
    padding: 2rem;
}

.installer-page h1 {
    text-align: center;
    margin-bottom: 0.5rem;
}

.installer-page .subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 2rem;
}

.installer-container {
    background: #f9f9f9;
    border-radius: 8px;
    padding: 2rem;
}

.installer-form {
    margin-bottom: 2rem;
}
</style>

<script>
document.getElementById('installer-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const messageDiv = document.getElementById('install-message');

    const name = form.name.value;
    const email = form.email.value;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Installing...';
    messageDiv.innerHTML = '';

    try {
        const response = await fetch('/install', {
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

            // Redirect after a delay
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 3000);
            }
        } else {
            messageDiv.innerHTML = '<div class="message message-error">' + data.message + '</div>';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Admin Account';
        }
    } catch (error) {
        messageDiv.innerHTML = '<div class="message message-error">Installation failed. Please check your database connection.</div>';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Create Admin Account';
    }
});
</script>
