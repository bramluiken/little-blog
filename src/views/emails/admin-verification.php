<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header { border-bottom: 3px solid #d32f2f; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #d32f2f; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
        .warning { background: #fff3cd; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; border-left: 4px solid #ffc107; }
        .tip { background: #f0fdf4; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; border-left: 4px solid #22c55e; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🔐 Admin Device Verification</h2>
        </div>

        <div class="content">
            <p>Hi <?= $guest_name ?>,</p>

            <p>You're receiving this email because an admin device was registered with the email address <strong><?= $email ?></strong>.</p>

            <div class="warning">
                <strong>⚠️ Security Notice:</strong> Admin devices must be verified before accessing admin features. This is required for security.
            </div>

            <p>Click the button below to verify this admin device:</p>

            <a href="<?= $verification_url ?>" class="button">Verify Admin Device</a>

            <div class="tip">
                <strong>Multiple Devices?</strong><br>
                You can use this same verification link on multiple admin devices. Just open this email on each device and click the link to verify them all.
            </div>

            <p style="margin-top: 20px; font-size: 14px; color: #64748b;">
                <strong>Advanced:</strong> To verify all devices at once (not device-specific),
                <a href="<?= $shared_verification_url ?>" style="color: #d32f2f;">click here</a>.
            </p>
        </div>

        <div class="footer">
            <p>If you didn't request this verification, please ignore this email or contact the system administrator.</p>
            <p>This verification link never expires and can be used multiple times on different devices.</p>
        </div>
    </div>
</body>
</html>
