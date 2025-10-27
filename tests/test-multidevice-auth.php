<?php

/**
 * Test Script: Multi-Device Guest Authentication
 *
 * This script simulates two devices authenticating with the same guest account
 * and verifies both can maintain separate sessions simultaneously.
 */

// Define BASE_PATH for load-env.php
define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/../src/config/load-env.php';
require_once __DIR__ . '/../src/core/Database.php';
require_once __DIR__ . '/../src/core/JWT.php';
require_once __DIR__ . '/../src/models/Guest.php';

echo "=== Multi-Device Authentication Test ===\n\n";

$guestModel = new Guest();

// Test email
$testEmail = 'testguest@example.com';
$testName = 'Test Guest';

echo "Step 1: Creating/Getting guest account for: $testEmail\n";

// Simulate Device A login
echo "\n--- DEVICE A (Phone) ---\n";
$deviceA = $guestModel->createOrGet($testName, $testEmail);
echo "Device A Token: " . substr($deviceA['token'], 0, 50) . "...\n";
echo "Guest ID: {$deviceA['id']}\n";

// Simulate Device B login
echo "\n--- DEVICE B (Laptop) ---\n";
$deviceB = $guestModel->createOrGet($testName, $testEmail);
echo "Device B Token: " . substr($deviceB['token'], 0, 50) . "...\n";
echo "Guest ID: {$deviceB['id']}\n";

// Verify both devices have different tokens
if ($deviceA['token'] === $deviceB['token']) {
    echo "\n❌ FAIL: Both devices received the same token!\n";
    exit(1);
}

echo "\n✅ SUCCESS: Devices received different tokens\n";

// Verify Device A token still works
echo "\n--- Verifying Device A Token ---\n";
$verifyA = $guestModel->verifyToken($deviceA['token']);
if ($verifyA && $verifyA['email'] === $testEmail) {
    echo "✅ Device A token is VALID\n";
} else {
    echo "❌ Device A token is INVALID\n";
    exit(1);
}

// Verify Device B token still works
echo "\n--- Verifying Device B Token ---\n";
$verifyB = $guestModel->verifyToken($deviceB['token']);
if ($verifyB && $verifyB['email'] === $testEmail) {
    echo "✅ Device B token is VALID\n";
} else {
    echo "❌ Device B token is INVALID\n";
    exit(1);
}

// Check how many sessions exist
echo "\n--- Active Sessions ---\n";
$sessions = $guestModel->getSessions($deviceA['id']);
echo "Total active sessions: " . count($sessions) . "\n";

if (count($sessions) >= 2) {
    echo "✅ SUCCESS: Multiple sessions exist\n";
} else {
    echo "❌ FAIL: Expected at least 2 sessions, found " . count($sessions) . "\n";
    exit(1);
}

foreach ($sessions as $i => $session) {
    echo "\nSession " . ($i + 1) . ":\n";
    echo "  ID: {$session['id']}\n";
    echo "  User Agent: " . ($session['user_agent'] ?? 'N/A') . "\n";
    echo "  IP Address: " . ($session['ip_address'] ?? 'N/A') . "\n";
    echo "  Last Active: {$session['last_active_at']}\n";
}

// Test session revocation
echo "\n--- Testing Session Revocation ---\n";
$tokenHashA = JWT::hash($deviceA['token']);
echo "Revoking Device A's session...\n";
$guestModel->revokeSession($tokenHashA);

// Verify Device A token no longer works
$verifyAAfterRevoke = $guestModel->verifyToken($deviceA['token']);
if (!$verifyAAfterRevoke) {
    echo "✅ Device A token successfully revoked\n";
} else {
    echo "❌ FAIL: Device A token still valid after revocation\n";
    exit(1);
}

// Verify Device B token still works
$verifyBAfterRevoke = $guestModel->verifyToken($deviceB['token']);
if ($verifyBAfterRevoke && $verifyBAfterRevoke['email'] === $testEmail) {
    echo "✅ Device B token still valid (not affected by Device A revocation)\n";
} else {
    echo "❌ FAIL: Device B token was affected by Device A revocation\n";
    exit(1);
}

// Check session count after revocation
$sessionsAfterRevoke = $guestModel->getSessions($deviceA['id']);
echo "\nActive sessions after Device A revocation: " . count($sessionsAfterRevoke) . "\n";

if (count($sessionsAfterRevoke) === count($sessions) - 1) {
    echo "✅ SUCCESS: Session count decreased by 1\n";
} else {
    echo "❌ FAIL: Expected " . (count($sessions) - 1) . " sessions, found " . count($sessionsAfterRevoke) . "\n";
}

// Clean up - revoke all remaining sessions
echo "\n--- Cleanup ---\n";
$guestModel->revokeAllSessions($deviceA['id']);
echo "All sessions revoked\n";

$finalSessions = $guestModel->getSessions($deviceA['id']);
if (count($finalSessions) === 0) {
    echo "✅ All sessions successfully cleared\n";
} else {
    echo "❌ FAIL: Sessions still exist after revokeAllSessions()\n";
}

echo "\n=== ALL TESTS PASSED ===\n";
