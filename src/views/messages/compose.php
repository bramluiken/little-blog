<?php
$pageTitle = 'Send a Message';
?>

<div class="message-compose-page">
    <h2>Send a Private Message</h2>

    <form id="message-form">
        <!-- Message content (shown first - guest can start typing immediately) -->
        <div class="form-group">
            <label for="content" class="form-label">Your Message</label>
            <textarea id="content" name="content" class="form-textarea" rows="8" required autofocus placeholder="Start typing your message..."></textarea>
        </div>

        <div class="form-group">
            <label for="subject" class="form-label">Subject (Optional)</label>
            <input type="text" id="subject" name="subject" class="form-input" placeholder="Message subject">
        </div>

        <!-- Email field (shown after user starts typing) -->
        <div class="form-group" id="email-field" style="display: none;">
            <label for="email" class="form-label">Your Email</label>
            <input type="email" id="email" name="email" class="form-input" required placeholder="you@example.com">
            <p class="form-hint">We'll send you a link to view replies</p>
        </div>

        <!-- Name field (shown only for new emails) -->
        <div class="form-group" id="name-field" style="display: none;">
            <label for="name" class="form-label">Your Name</label>
            <input type="text" id="name" name="name" class="form-input" placeholder="Your name">
        </div>

        <button type="submit" class="btn btn-primary" id="send-btn" style="display: none;">Send Message</button>
    </form>

    <div id="message-status" class="mt-1"></div>
</div>

<script>
let guestEmail = '';
let guestName = '';
let isNewGuest = false;
let hasStartedTyping = false;

// Show email field when user starts typing their message
document.getElementById('content').addEventListener('input', function() {
    if (!hasStartedTyping && this.value.trim().length > 10) {
        hasStartedTyping = true;
        document.getElementById('email-field').style.display = 'block';
        document.getElementById('send-btn').style.display = 'inline-block';
    }
});

// Check email when user enters it
document.getElementById('email').addEventListener('blur', async function() {
    const email = this.value.trim();

    if (!email || !email.includes('@')) {
        return;
    }

    guestEmail = email;

    try {
        // Check if guest exists
        const response = await fetch('/api/guest/check', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email })
        });

        const data = await response.json();

        if (data.exists) {
            // Existing guest - ready to send
            isNewGuest = false;
            document.getElementById('name-field').style.display = 'none';
            guestName = data.name;

            // Show friendly message
            document.getElementById('message-status').innerHTML =
                '<div class="message message-info">Welcome back, ' + data.name + '! Ready to send.</div>';
        } else {
            // New guest - ask for name
            isNewGuest = true;
            document.getElementById('name-field').style.display = 'block';
            document.getElementById('name-field').querySelector('input').required = true;
            document.getElementById('name').focus();
        }
    } catch (error) {
        console.error('Error checking email:', error);
    }
});

// Store name when entered
document.getElementById('name').addEventListener('blur', function() {
    const name = this.value.trim();
    if (name) {
        guestName = name;
    }
});

// Handle form submission
document.getElementById('message-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const email = document.getElementById('email').value.trim();
    const name = document.getElementById('name').value.trim();
    const subject = document.getElementById('subject').value;
    const content = document.getElementById('content').value.trim();

    if (!content) {
        document.getElementById('message-status').innerHTML =
            '<div class="message message-error">Please write a message.</div>';
        return;
    }

    if (!email) {
        document.getElementById('message-status').innerHTML =
            '<div class="message message-error">Please enter your email address.</div>';
        document.getElementById('email').focus();
        return;
    }

    if (isNewGuest && !name) {
        document.getElementById('message-status').innerHTML =
            '<div class="message message-error">Please enter your name.</div>';
        document.getElementById('name').focus();
        return;
    }

    const submitBtn = document.getElementById('send-btn');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';

    try {
        const response = await fetch('/api/messages/send-seamless', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                email: email || guestEmail,
                name: name || guestName,
                subject,
                content
            })
        });

        const data = await response.json();

        if (data.success) {
            document.getElementById('message-status').innerHTML =
                '<div class="message message-success">' +
                'Message sent successfully! Check your email (' + email + ') for a login link to view replies.' +
                '</div>';
            this.reset();
            document.getElementById('email-field').style.display = 'none';
            document.getElementById('name-field').style.display = 'none';
            document.getElementById('send-btn').style.display = 'none';
            hasStartedTyping = false;
        } else {
            document.getElementById('message-status').innerHTML =
                '<div class="message message-error">' + (data.message || 'Failed to send message') + '</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        document.getElementById('message-status').innerHTML =
            '<div class="message message-error">Error sending message. Please try again.</div>';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Message';
    }
});
</script>
