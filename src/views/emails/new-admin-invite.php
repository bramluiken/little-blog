<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header { border-bottom: 3px solid: #2563eb; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #2563eb; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
        .highlight { background: #dbeafe; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; border-left: 4px solid #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🎉 Welcome to the Admin Team!</h2>
        </div>

        <div class="content">
            <p>Hi <?= $guest_name ?>,</p>

            <p>You've been invited to become an administrator for <strong><?= getenv('APP_NAME') ?: 'Little Blog' ?></strong>!</p>

            <div class="highlight">
                <strong>Getting Started:</strong><br>
                Click the button below to verify your admin account and set up your first admin device.
            </div>

            <a href="<?= $verification_url ?>" class="button">Verify Admin Account</a>

            <p style="margin-top: 20px;">After verification, you'll be able to:</p>
            <ul>
                <li>Create and manage blog posts (blurts)</li>
                <li>Respond to guest messages</li>
                <li>Manage other admin accounts</li>
                <li>View all guest interactions</li>
            </ul>

            <h3 style="margin-top: 30px;">Device-Based Authentication</h3>
            <p>This system uses device-based authentication. Here's how it works:</p>
            <ul style="font-size: 14px;">
                <li><strong>One-time verification:</strong> Verify once per device</li>
                <li><strong>No passwords:</strong> Authentication via email only</li>
                <li><strong>Multi-device support:</strong> Use the same verification link on all your devices</li>
                <li><strong>Permanent sessions:</strong> Devices stay authenticated forever</li>
            </ul>
        </div>

        <div class="footer">
            <p>If you didn't expect this invitation, please contact the administrator who invited you.</p>
            <p>This verification link never expires and can be used on multiple devices.</p>
        </div>
    </div>
</body>
</html>
