<?php

/**
 * Guest Check API
 *
 * Check if a guest email exists and return basic info
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/Guest.php';

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$email = $data['email'] ?? '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'Valid email is required'
    ]);
    exit;
}

try {
    $guestModel = new Guest();
    $guest = $guestModel->getByEmail($email);

    if ($guest) {
        // Generate fresh token for returning guest
        $token = $guestModel->refreshToken($guest['id']);

        echo json_encode([
            'exists' => true,
            'name' => $guest['name'],
            'email' => $guest['email'],
            'token' => $token
        ]);
    } else {
        echo json_encode([
            'exists' => false
        ]);
    }
} catch (Exception $e) {
    error_log('Guest check error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'An error occurred'
    ]);
}
