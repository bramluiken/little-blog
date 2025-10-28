<?php

/**
 * AdminAuth Class
 *
 * Handles device-based admin authentication using JWT tokens
 * Admins are special identities with is_admin=true flag
 * Reuses the device session system but requires email verification
 */
class AdminAuth {
    private $guestModel;
    private $identityModel;

    public function __construct() {
        $this->guestModel = new Guest();
        $this->identityModel = new Identity();
    }

    /**
     * Get current admin from device token
     * Returns admin identity if authenticated and is admin, null otherwise
     */
    public static function getCurrentAdmin() {
        // Reuse guest device token verification
        $device = GuestController::getCurrentGuest();

        if (!$device) {
            return null;
        }

        // Check if device is linked to an admin identity
        if (!isset($device['identity_id']) || !$device['identity_id']) {
            return null;
        }

        // Check if identity is admin
        $identityModel = new Identity();
        $identity = $identityModel->getById($device['identity_id']);

        if (!$identity || !$identity['is_admin']) {
            return null;
        }

        // Check if email is verified (required for admin)
        if (!$device['email_verified']) {
            return null;
        }

        // Return combined admin data
        return array_merge($device, [
            'is_admin' => true,
            'identity' => $identity
        ]);
    }

    /**
     * Require admin authentication (redirect to /admin/auth if not authenticated)
     */
    public static function requireAdminAuth() {
        $admin = self::getCurrentAdmin();

        if (!$admin) {
            Router::redirect('/admin/auth');
        }

        return $admin;
    }

    /**
     * Require admin authentication for API requests (return JSON 401)
     */
    public static function requireAdminApiAuth() {
        $admin = self::getCurrentAdmin();

        if (!$admin) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Unauthorized',
                'message' => 'Admin authentication required'
            ]);
            exit;
        }

        return $admin;
    }

    /**
     * Check if currently authenticated user is admin
     */
    public static function isAdmin() {
        $admin = self::getCurrentAdmin();
        return $admin !== null;
    }

    /**
     * Get admin identity details
     */
    public static function getAdminIdentity() {
        $admin = self::getCurrentAdmin();
        return $admin ? $admin['identity'] : null;
    }

    /**
     * Get admin device session ID
     */
    public static function getAdminDeviceId() {
        $admin = self::getCurrentAdmin();
        return $admin ? $admin['id'] : null;
    }

    /**
     * Get admin identity ID
     */
    public static function getAdminIdentityId() {
        $admin = self::getCurrentAdmin();
        return $admin ? $admin['identity_id'] : null;
    }
}
