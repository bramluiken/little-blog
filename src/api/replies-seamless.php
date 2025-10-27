<?php

/**
 * Seamless Reply API
 *
 * Accept replies without pre-authentication
 * Creates/gets guest, posts reply, sends auth email
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/JWT.php';
require_once __DIR__ . '/../models/Guest.php';
require_once __DIR__ . '/../models/Reply.php';
require_once __DIR__ . '/../models/Blurt.php';
require_once __DIR__ . '/../core/Email.php';

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$blurtId = $data['blurt_id'] ?? null;
$email = $data['email'] ?? '';
$name = $data['name'] ?? '';
$content = $data['content'] ?? '';

// Validate input
if (!$blurtId || empty($email) || empty($content)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Blurt ID, email, and content are required'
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
    $replyModel = new Reply();
    $blurtModel = new Blurt();
    $emailService = new Email();

    // Check if blurt exists
    $blurt = $blurtModel->getById($blurtId);
    if (!$blurt) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Blurt not found'
        ]);
        exit;
    }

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

    // Create the reply
    $replyId = $replyModel->create($blurtId, $guestId, $content);
    $reply = $replyModel->getById($replyId);

    // Send notification email to admin
    $emailService->sendNewReplyNotification($reply, $blurt);

    echo json_encode([
        'success' => true,
        'message' => 'Reply posted successfully',
        'reply' => [
            'id' => $replyId,
            'guest_name' => $guestName,
            'content' => $content
        ]
    ]);

} catch (Exception $e) {
    error_log('Seamless reply error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
