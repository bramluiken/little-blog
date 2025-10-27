<?php

/**
 * Seamless Message API
 *
 * Accept private messages without pre-authentication
 * Creates/gets guest, posts message, sends auth email
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/JWT.php';
require_once __DIR__ . '/../models/Guest.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../core/Email.php';

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$email = $data['email'] ?? '';
$name = $data['name'] ?? '';
$subject = $data['subject'] ?? null;
$content = $data['content'] ?? '';

// Validate input
if (empty($email) || empty($content)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Email and content are required'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email address'
    ]);
    exit;
}

try {
    $guestModel = new Guest();
    $messageModel = new Message();
    $emailService = new Email();

    // Get or create guest
    $existingGuest = $guestModel->getByEmail($email);

    if ($existingGuest) {
        $guestId = $existingGuest['id'];
        $guestName = $existingGuest['name'];
    } else {
        // New guest - name is required
        if (empty($name)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Name is required for new users'
            ]);
            exit;
        }

        // Create new guest
        $guestData = $guestModel->createOrGet($name, $email);
        $guestId = $guestData['id'];
        $guestName = $name;

        // Send auth link email
        $emailService->sendGuestAuthLink($guestData, $guestData['token']);
    }

    // Create the message
    $messageId = $messageModel->create(
        $guestId,
        true, // from_guest
        $content,
        $subject
    );

    $message = $messageModel->getById($messageId);

    // Send notification email to admin
    $emailService->sendNewMessageNotification($message);

    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully',
        'data' => [
            'id' => $messageId,
            'guest_name' => $guestName
        ]
    ]);

} catch (Exception $e) {
    error_log('Seamless message error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
