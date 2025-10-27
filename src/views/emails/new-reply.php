<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header { border-bottom: 3px solid #2563eb; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .blurt-preview { background: #f8fafc; padding: 15px; border-left: 4px solid #cbd5e1; margin: 15px 0; }
        .reply-content { background: #dbeafe; padding: 15px; border-left: 4px solid #2563eb; margin: 15px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #2563eb; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>New Reply on Your Blurt</h2>
        </div>

        <div class="content">
            <p><strong><?= $guest_name ?></strong> (<?= $guest_email ?>) replied to your blurt:</p>

            <div class="blurt-preview">
                <strong>Your blurt:</strong><br>
                <?= $blurt_preview ?>
            </div>

            <div class="reply-content">
                <strong>Reply:</strong><br>
                <?= $reply_content ?>
            </div>

            <a href="<?= $reply_url ?>" class="button">View Reply</a>
        </div>

        <div class="footer">
            <p>You're receiving this because you posted a blurt on Little Blog.</p>
        </div>
    </div>
</body>
</html>
