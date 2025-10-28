<?php
$pageTitle = 'Send a Message';

// Check if guest is authenticated
$guest = null;
$guestToken = '';
if (isset($_SESSION['guest_id'])) {
    $guestModel = new \App\Models\Guest($this->db);
    $guest = $guestModel->getById($_SESSION['guest_id']);
    if ($guest && isset($_SESSION['guest_token'])) {
        $guestToken = $_SESSION['guest_token'];
    }
}
?>

<div class="message-compose-page">
    <h2>Send a Private Message</h2>

    <form
        id="message-form"
        class="message-form-seamless"
        <?php if (isset($guest) && $guest): ?>
            data-guest-email="<?= $this->escape($guest['email']) ?>"
            data-guest-name="<?= $this->escape($guest['name']) ?>"
            data-guest-token="<?= $this->escape($guestToken) ?>"
        <?php endif; ?>
    >
        <!-- Form will be rendered by ReplyForm.js -->
    </form>

    <div id="message-status" class="mt-1"></div>
</div>

<script src="/js/reply-form.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const messageForm = document.getElementById('message-form');

    if (messageForm) {
        // Get guest data from data attributes if authenticated
        const guestEmail = messageForm.dataset.guestEmail;
        const guestName = messageForm.dataset.guestName;
        const guestToken = messageForm.dataset.guestToken;

        const guestData = (guestEmail && guestName) ? {
            email: guestEmail,
            name: guestName,
            token: guestToken
        } : null;

        // Configure for private messages
        const messageConfig = {
            type: 'message',
            endpoint: '/api/messages/send-seamless',
            submitButtonText: 'Send Message',
            submittingText: 'Sending...',
            successMessage: 'Message sent successfully! Check your email for a login link to view replies.',
            placeholderText: 'Write your message...',
            includeSubject: true,
            reloadOnSuccess: false
        };

        // Initialize ReplyForm with message configuration
        ReplyForm.init(messageForm, null, guestData, messageConfig);
    }
});
</script>
