<?php
$pageTitle = 'Admin Email Verified';
?>

<div class="admin-verified-page">
    <?php if (isset($success)): ?>
        <div class="message message-success">
            <h2>✓ Admin Email Verified!</h2>
            <p><?= htmlspecialchars($success) ?></p>
        </div>

        <?php if (isset($device_token) && $device_token): ?>
            <script>
            // Store device token and redirect
            localStorage.setItem('admin_device_token', '<?= htmlspecialchars($device_token, ENT_QUOTES) ?>');
            setTimeout(() => {
                window.location.href = '/admin/manage';
            }, 2000);
            </script>
            <p style="text-align: center;">Redirecting to admin panel...</p>
        <?php else: ?>
            <p style="text-align: center;">
                <a href="/admin/auth" class="btn btn-primary">Continue to Admin Login</a>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <div class="message message-error">
            <h2>✗ Verification Failed</h2>
            <p><?= htmlspecialchars($error ?? 'Invalid verification token') ?></p>
        </div>

        <p style="text-align: center;">
            <a href="/admin/auth" class="btn btn-primary">Back to Admin Login</a>
        </p>
    <?php endif; ?>
</div>
