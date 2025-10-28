<?php

/**
 * Guest Check API - DISABLED FOR SECURITY
 *
 * This endpoint has been disabled to prevent email enumeration attacks (Security Option 3).
 * All guest verification now happens via email magic links.
 *
 * Previously, this endpoint would reveal if an email was registered and return the guest's name,
 * allowing attackers to enumerate registered emails and impersonate guests.
 */

header('Content-Type: application/json');
http_response_code(410); // Gone

echo json_encode([
    'error' => true,
    'message' => 'This endpoint has been disabled. Email verification is now required for all guests.'
]);
