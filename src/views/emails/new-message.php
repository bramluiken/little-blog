<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header { border-bottom: 3px solid #10b981; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .message-content { background: #d1fae5; padding: 15px; border-left: 4px solid #10b981; margin: 15px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #10b981; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
        .reply-info { background: #fef3c7; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>New Private Message</h2>
        </div>

        <div class="content">
            <p><strong>From:</strong> <?= $guest_name ?> (<?= $guest_email ?>)</p>
            <p><strong>Subject:</strong> <?= $message_subject ?></p>

            <div class="message-content">
                <?= $message_content ?>
            </div>

            <a href="<?= $conversation_url ?>" class="button">View Conversation</a>

            <div class="reply-info">
                <strong>💡 Quick Tip:</strong> Reply directly to this email to send a message back to <?= $guest_name ?>. Your reply will be posted to the conversation thread.
            </div>
        </div>

        <div class="footer">
            <p>You're receiving this because you're the admin of Little Blog.</p>
        </div>
    </div>
</body>
</html>
