<?php

/**
 * Seamless Reply API
 *
 * Accept replies without pre-authentication
 * Creates/gets guest, posts reply, sends auth email
 */

header('Content-Type: application/json');

// Note: BASE_PATH is already defined in index.php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/JWT.php';
require_once __DIR__ . '/../core/RateLimit.php';
require_once __DIR__ . '/../models/Guest.php';
require_once __DIR__ . '/../models/Reply.php';
require_once __DIR__ . '/../models/Blurt.php';
require_once __DIR__ . '/../core/Email.php';

$rateLimit = new RateLimit();
$clientIp = RateLimit::getClientIp();

if (!$rateLimit->check('reply_submit', $clientIp, 5, 60)) {
    http_response_code(429);
    $resetTime = $rateLimit->getResetTime('reply_submit', $clientIp, 60);
    echo json_encode([
        'success' => false,
        'message' => 'Too many attempts. Please try again in ' . ceil($resetTime / 60) . ' minute(s).'
    ]);
    exit;
}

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

    // Option 1 & 3: Always require email verification, never expose if guest exists
    $existingGuest = $guestModel->getByEmail($email);

    if ($existingGuest) {
        // Existing guest - require email verification (Option 1)
        $guestId = $existingGuest['id'];
        $guestName = $existingGuest['name'];
        $token = $guestModel->refreshToken($guestId);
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
        try {
            $guestData = $guestModel->createOrGet($name, $email);
            $guestId = $guestData['id'];
            $guestName = $name;
            $token = $guestData['token'];
        } catch (PDOException $e) {
            // Handle race condition - guest was created between our check and insert
            if (strpos($e->getMessage(), 'duplicate key') !== false || strpos($e->getMessage(), '23505') !== false) {
                $existingGuest = $guestModel->getByEmail($email);
                if ($existingGuest) {
                    $guestId = $existingGuest['id'];
                    $guestName = $existingGuest['name'];
                    $token = $guestModel->refreshToken($guestId);
                } else {
                    throw $e;
                }
            } else {
                throw $e;
            }
        }
    }

    // Create the reply
    $replyId = $replyModel->create($blurtId, $guestId, $content);
    $reply = $replyModel->getById($replyId);

    // Option 1: Always send verification email (both new and existing guests)
    $emailService->sendGuestAuthLink([
        'id' => $guestId,
        'name' => $guestName,
        'email' => $email
    ], $token);

    // Send notification email to admin
    $emailService->sendNewReplyNotification($reply, $blurt);

    // Option 3: Generic response - don't reveal if guest existed
    echo json_encode([
        'success' => true,
        'message' => 'Reply submitted! Check your email to verify and see your reply.',
        'requiresVerification' => true
    ]);

} catch (Exception $e) {
    error_log('Seamless reply error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
