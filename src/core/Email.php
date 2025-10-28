<?php

/**
 * Email Service
 *
 * Handles sending emails for notifications and private messages
 * Uses PHP's mail() function by default, but can be extended for SMTP
 */
class Email {
    private $fromEmail;
    private $fromName;
    private $replyToEmail;

    public function __construct() {
        $this->fromEmail = getenv('MAIL_FROM_ADDRESS') ?: 'noreply@littleblog.local';
        $this->fromName = getenv('MAIL_FROM_NAME') ?: 'Little Blog';
        $this->replyToEmail = getenv('ADMIN_EMAIL') ?: 'admin@littleblog.local';
    }

    /**
     * Send a simple email
     */
    public function send($to, $subject, $htmlBody, $textBody = null, $replyTo = null, $messageId = null) {
        // If no text body provided, strip HTML from html body
        if ($textBody === null) {
            $textBody = strip_tags($htmlBody);
        }

        // Prepare headers
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'From: ' . $this->fromName . ' <' . $this->fromEmail . '>';

        if ($replyTo) {
            $headers[] = 'Reply-To: ' . $replyTo;
        } else {
            $headers[] = 'Reply-To: ' . $this->replyToEmail;
        }

        if ($messageId) {
            $headers[] = 'Message-ID: <' . $messageId . '@' . parse_url($this->fromEmail, PHP_URL_HOST) . '>';
        }

        $headers[] = 'X-Mailer: PHP/' . phpversion();

        try {
            $success = mail($to, $subject, $htmlBody, implode("\r\n", $headers));

            if (!$success) {
                error_log("Failed to send email to: $to");
                return false;
            }

            return true;
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send new reply notification to admin
     */
    public function sendNewReplyNotification($reply, $blurt) {
        $subject = 'New reply on your blurt';

        $blurtPreview = mb_substr($blurt['content'], 0, 100);
        if (strlen($blurt['content']) > 100) {
            $blurtPreview .= '...';
        }

        $replyPreview = mb_substr($reply['content'], 0, 200);
        if (strlen($reply['content']) > 200) {
            $replyPreview .= '...';
        }

        $htmlBody = $this->renderTemplate('new-reply', [
            'guest_name' => htmlspecialchars($reply['guest_name']),
            'guest_email' => htmlspecialchars($reply['guest_email']),
            'blurt_preview' => htmlspecialchars($blurtPreview),
            'reply_content' => nl2br(htmlspecialchars($reply['content'])),
            'blurt_url' => $this->url('/blurts/' . $blurt['id']),
            'reply_url' => $this->url('/blurts/' . $blurt['id'] . '#reply-' . $reply['id'])
        ]);

        return $this->send($this->replyToEmail, $subject, $htmlBody);
    }

    /**
     * Send new private message notification to admin
     */
    public function sendNewMessageNotification($message) {
        $subject = 'New private message from ' . $message['guest_name'];

        $messageId = 'msg-' . $message['id'] . '-' . time();

        $htmlBody = $this->renderTemplate('new-message', [
            'guest_name' => htmlspecialchars($message['guest_name']),
            'guest_email' => htmlspecialchars($message['guest_email']),
            'message_subject' => htmlspecialchars($message['subject'] ?? 'No subject'),
            'message_content' => nl2br(htmlspecialchars($message['content'])),
            'conversation_url' => $this->url('/messages/' . $message['guest_id'])
        ]);

        return $this->send(
            $this->replyToEmail,
            $subject,
            $htmlBody,
            null,
            $message['guest_email'], // Set guest email as reply-to
            $messageId
        );
    }

    /**
     * Send message reply to guest
     */
    public function sendMessageReply($message, $replyContent) {
        $subject = $message['subject'] ? 'Re: ' . $message['subject'] : 'Message from ' . $this->fromName;

        $htmlBody = $this->renderTemplate('message-reply', [
            'guest_name' => htmlspecialchars($message['guest_name']),
            'reply_content' => nl2br(htmlspecialchars($replyContent)),
            'conversation_url' => $this->url('/messages/view?token=' . $this->generateGuestToken($message['guest_id']))
        ]);

        return $this->send($message['guest_email'], $subject, $htmlBody, null, $this->replyToEmail);
    }

    /**
     * Send guest verification email
     */
    public function sendGuestVerification($guest) {
        $subject = 'Verify your email address';

        $htmlBody = $this->renderTemplate('guest-verification', [
            'guest_name' => htmlspecialchars($guest['name']),
            'verification_url' => $this->url('/guest/verify?token=' . $guest['verification_token'])
        ]);

        return $this->send($guest['email'], $subject, $htmlBody);
    }

    /**
     * Send guest authentication link
     */
    public function sendGuestAuthLink($guest, $token) {
        $subject = 'Your login link for ' . $this->fromName;

        $htmlBody = $this->renderTemplate('guest-auth-link', [
            'guest_name' => htmlspecialchars($guest['name']),
            'auth_url' => $this->url('/guest/auth?token=' . urlencode($token))
        ]);

        return $this->send($guest['email'], $subject, $htmlBody);
    }

    /**
     * Send device verification email
     * Can be used on multiple devices with the same verification link
     */
    public function sendDeviceVerification($device, $verificationToken) {
        $subject = 'Verify your device for ' . $this->fromName;

        $htmlBody = $this->renderTemplate('device-verification', [
            'guest_name' => htmlspecialchars($device['name']),
            'email' => htmlspecialchars($device['email']),
            'verification_url' => $this->url('/guest/verify?token=' . $verificationToken . '&device_token=' . urlencode($device['token'])),
            'shared_verification_url' => $this->url('/guest/verify?token=' . $verificationToken)
        ]);

        return $this->send($device['email'], $subject, $htmlBody);
    }

    /**
     * Send admin verification email
     * Admin devices must always verify for security
     */
    public function sendAdminVerification($admin, $verificationToken) {
        $subject = 'Verify your admin device for ' . $this->fromName;

        $htmlBody = $this->renderTemplate('admin-verification', [
            'guest_name' => htmlspecialchars($admin['name']),
            'email' => htmlspecialchars($admin['email']),
            'verification_url' => $this->url('/admin/verify?token=' . $verificationToken . '&device_token=' . urlencode($admin['token'])),
            'shared_verification_url' => $this->url('/admin/verify?token=' . $verificationToken)
        ]);

        return $this->send($admin['email'], $subject, $htmlBody);
    }

    /**
     * Send new admin invitation email
     * Sent when an existing admin creates a new admin account
     */
    public function sendNewAdminInvite($admin, $verificationToken) {
        $subject = 'Admin Invitation for ' . $this->fromName;

        $htmlBody = $this->renderTemplate('new-admin-invite', [
            'guest_name' => htmlspecialchars($admin['name']),
            'email' => htmlspecialchars($admin['email']),
            'verification_url' => $this->url('/admin/verify?token=' . $verificationToken)
        ]);

        return $this->send($admin['email'], $subject, $htmlBody);
    }

    /**
     * Render email template
     */
    private function renderTemplate($template, $data) {
        // Using EXTR_SKIP for safety
        extract($data, EXTR_SKIP);

        ob_start();

        $templatePath = __DIR__ . '/../views/emails/' . $template . '.php';

        if (!file_exists($templatePath)) {
            // Fallback to simple template
            return $this->getSimpleTemplate($data);
        }

        include $templatePath;

        return ob_get_clean();
    }

    /**
     * Simple fallback email template
     */
    private function getSimpleTemplate($data) {
        $content = '';
        foreach ($data as $key => $value) {
            $content .= '<p><strong>' . ucwords(str_replace('_', ' ', $key)) . ':</strong> ' . $value . '</p>';
        }

        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #2563eb; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        ' . $content . '
    </div>
</body>
</html>';
    }

    /**
     * Generate URL
     */
    private function url($path) {
        $baseUrl = getenv('APP_URL') ?: 'http://localhost';
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Generate guest token for message viewing
     */
    private function generateGuestToken($guestId) {
        $guestModel = new Guest();
        $guest = $guestModel->getById($guestId);

        if (!$guest) {
            return '';
        }

        return JWT::encode([
            'guest_id' => $guestId,
            'email' => $guest['email'],
            'type' => 'guest'
        ], 86400); // 24 hour token
    }
}
