<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header { border-bottom: 3px solid #2563eb; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #2563eb; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
        .button-secondary { background-color: #64748b; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
        .info { background: #dbeafe; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; border-left: 4px solid #2563eb; }
        .tip { background: #f0fdf4; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; border-left: 4px solid #22c55e; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Verify Your Device</h2>
        </div>

        <div class="content">
            <p>Hi <?= $guest_name ?>,</p>

            <p>You're receiving this email because a device was registered with the email address <strong><?= $email ?></strong>.</p>

            <p>Click the button below to verify this device:</p>

            <a href="<?= $verification_url ?>" class="button">Verify This Device</a>

            <div class="tip">
                <strong>Multiple Devices?</strong><br>
                You can use this same verification link on multiple devices. Just open this email on each device and click the link to verify them all at once.
            </div>

            <div class="info">
                <strong>What happens after verification?</strong><br>
                All your verified devices will be linked to one identity. You'll maintain separate sessions on each device, but they'll share the same verified email address.
            </div>

            <p style="margin-top: 20px; font-size: 14px; color: #64748b;">
                <strong>Advanced:</strong> To verify all devices at once (not device-specific),
                <a href="<?= $shared_verification_url ?>" style="color: #2563eb;">click here</a>.
            </p>
        </div>

        <div class="footer">
            <p>If you didn't request this verification, you can safely ignore this email.</p>
            <p>This verification link never expires and can be used multiple times on different devices.</p>
        </div>
    </div>
</body>
</html>
