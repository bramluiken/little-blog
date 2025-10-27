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
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
        .warning { background: #fef3c7; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Your Login Link</h2>
        </div>

        <div class="content">
            <p>Hi <?= $guest_name ?>,</p>

            <p>Click the button below to log in to Little Blog:</p>

            <a href="<?= $auth_url ?>" class="button">Log In</a>

            <div class="warning">
                <strong>⚠️ Security Note:</strong> This link will expire in 30 days. Don't share this link with anyone.
            </div>
        </div>

        <div class="footer">
            <p>If you didn't request this login link, you can safely ignore this email.</p>
        </div>
    </div>
</body>
</html>
