<?php

/**
 * Email Webhook Handler
 *
 * Handles incoming email replies from services like SendGrid, Mailgun, or Postmark
 * This allows admins to reply to messages directly from their email client
 *
 * Configuration depends on your email service:
 * - SendGrid: Configure Inbound Parse Webhook
 * - Mailgun: Configure Routes
 * - Postmark: Configure Inbound Webhook
 */

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../models/Guest.php';
require_once __DIR__ . '/../core/Email.php';

// Log incoming webhook for debugging
error_log("Email webhook received: " . file_get_contents('php://input'));

/**
 * Parse email based on service
 */
function parseIncomingEmail() {
    $service = getenv('EMAIL_SERVICE') ?: 'generic';

    switch ($service) {
        case 'sendgrid':
            return parseSendGridEmail();
        case 'mailgun':
            return parseMailgunEmail();
        case 'postmark':
            return parsePostmarkEmail();
        default:
            return parseGenericEmail();
    }
}

/**
 * Parse SendGrid inbound parse
 */
function parseSendGridEmail() {
    return [
        'from' => $_POST['from'] ?? '',
        'to' => $_POST['to'] ?? '',
        'subject' => $_POST['subject'] ?? '',
        'text' => $_POST['text'] ?? '',
        'html' => $_POST['html'] ?? '',
        'headers' => $_POST['headers'] ?? ''
    ];
}

/**
 * Parse Mailgun email
 */
function parseMailgunEmail() {
    return [
        'from' => $_POST['From'] ?? $_POST['from'] ?? '',
        'to' => $_POST['To'] ?? $_POST['to'] ?? '',
        'subject' => $_POST['Subject'] ?? $_POST['subject'] ?? '',
        'text' => $_POST['body-plain'] ?? $_POST['stripped-text'] ?? '',
        'html' => $_POST['body-html'] ?? $_POST['stripped-html'] ?? '',
        'message_id' => $_POST['Message-Id'] ?? ''
    ];
}

/**
 * Parse Postmark email
 */
function parsePostmarkEmail() {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    return [
        'from' => $data['From'] ?? '',
        'to' => $data['To'] ?? '',
        'subject' => $data['Subject'] ?? '',
        'text' => $data['TextBody'] ?? '',
        'html' => $data['HtmlBody'] ?? '',
        'message_id' => $data['MessageID'] ?? ''
    ];
}

/**
 * Parse generic email (for manual testing)
 */
function parseGenericEmail() {
    return [
        'from' => $_POST['from'] ?? '',
        'to' => $_POST['to'] ?? '',
        'subject' => $_POST['subject'] ?? '',
        'text' => $_POST['text'] ?? '',
        'html' => $_POST['html'] ?? ''
    ];
}

/**
 * Extract email address from "Name <email@example.com>" format
 */
function extractEmail($emailString) {
    if (preg_match('/<(.+?)>/', $emailString, $matches)) {
        return $matches[1];
    }
    return trim($emailString);
}

/**
 * Clean email content (remove quoted text)
 */
function cleanEmailContent($content) {
    // Remove email signatures
    $lines = explode("\n", $content);
    $cleanLines = [];

    foreach ($lines as $line) {
        // Stop at common reply indicators
        if (preg_match('/^(On .+ wrote:|>|From:)/i', $line)) {
            break;
        }
        $cleanLines[] = $line;
    }

    return trim(implode("\n", $cleanLines));
}

// Main handler
try {
    $emailData = parseIncomingEmail();

    $fromEmail = extractEmail($emailData['from']);
    $content = cleanEmailContent($emailData['text']);

    if (empty($fromEmail) || empty($content)) {
        http_response_code(400);
        echo "Invalid email data";
        exit;
    }

    // Check if this is from the admin (replying to a guest message)
    $adminEmail = getenv('ADMIN_EMAIL') ?: 'admin@littleblog.local';

    $messageModel = new Message();
    $guestModel = new Guest();

    if (strtolower($fromEmail) === strtolower($adminEmail)) {
        // Admin is replying to a guest

        // Extract guest email from the To field or try to find from message ID
        $toEmail = extractEmail($emailData['to']);

        $guest = $guestModel->getByEmail($toEmail);

        if (!$guest) {
            error_log("Guest not found for email: $toEmail");
            http_response_code(404);
            echo "Guest not found";
            exit;
        }

        // Create message from admin to guest
        $messageId = $messageModel->create(
            $guest['id'],
            false, // from_guest = false
            $content,
            $emailData['subject']
        );

        $message = $messageModel->getById($messageId);

        // Send email notification to guest
        $emailService = new Email();
        $emailService->sendMessageReply($message, $content);

        echo "Message sent to guest";

    } else {
        // Guest is sending a message to admin

        $guest = $guestModel->getByEmail($fromEmail);

        if (!$guest) {
            // Create new guest if doesn't exist
            $nameParts = explode('<', $emailData['from']);
            $name = trim($nameParts[0]) ?: 'Guest';

            $guestData = $guestModel->createOrGet($name, $fromEmail);
            $guest = $guestModel->getById($guestData['id']);
        }

        // Create message from guest to admin
        $messageId = $messageModel->create(
            $guest['id'],
            true, // from_guest = true
            $content,
            $emailData['subject'],
            null,
            $emailData['message_id'] ?? null
        );

        $message = $messageModel->getById($messageId);

        // Send notification to admin
        $emailService = new Email();
        $emailService->sendNewMessageNotification($message);

        echo "Message received from guest";
    }

    http_response_code(200);

} catch (Exception $e) {
    error_log("Email webhook error: " . $e->getMessage());
    http_response_code(500);
    echo "Error processing email";
}
