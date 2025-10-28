<?php

/**
 * Guest Model (Device Sessions)
 *
 * Handles device-based JWT authentication for guest users
 * Each device gets a persistent session that never expires
 * Multiple devices can share an email and link to a unified identity
 */
class Guest {
    private $db;
    private $identityModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->identityModel = new GuestIdentity();
    }

    /**
     * Create or get device session based on email existence and verification status
     *
     * Flow:
     * - New email: Create verified device immediately
     * - Existing verified email: Create unverified device, require verification
     * - Existing unverified email: Create device with shared verification token
     */
    public function createOrGetDeviceSession($name, $email) {
        // Check if any device with this email exists
        $existingDevices = $this->getDevicesByEmail($email);
        $hasVerifiedDevice = false;
        $sharedVerificationToken = null;

        foreach ($existingDevices as $device) {
            if ($device['email_verified']) {
                $hasVerifiedDevice = true;
                break;
            }
            if (!$sharedVerificationToken && $device['verification_token']) {
                $sharedVerificationToken = $device['verification_token'];
            }
        }

        // Generate device token with unique device ID
        $deviceId = bin2hex(random_bytes(16));
        $token = JWT::encode([
            'email' => $email,
            'name' => $name,
            'type' => 'guest',
            'device_id' => $deviceId,
            'issued_at' => time()
        ]);

        $tokenHash = JWT::hash($token);

        if ($hasVerifiedDevice) {
            // Email exists with verified device - new device must verify
            // Use existing identity's verification token or create new one
            $identity = $this->identityModel->getByEmail($email);
            $verificationToken = $identity['verification_token'] ?? bin2hex(random_bytes(32));

            // Update identity with verification token if not present
            if (!$identity['verification_token']) {
                $this->db->execute(
                    "UPDATE guest_identities SET verification_token = :token WHERE id = :id",
                    [':token' => $verificationToken, ':id' => $identity['id']]
                );
            }

            // Create unverified device session
            $this->createDeviceSession($tokenHash, null, $name, $email, false, $verificationToken);

            return [
                'device_id' => $this->db->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'token' => $token,
                'email_verified' => false,
                'verification_token' => $verificationToken,
                'requires_verification' => true,
                'reason' => 'email_already_verified'
            ];

        } elseif (!empty($existingDevices)) {
            // Email exists but no verified devices yet - share verification token
            if (!$sharedVerificationToken) {
                $sharedVerificationToken = bin2hex(random_bytes(32));
            }

            // Create device session with shared verification token
            $this->createDeviceSession($tokenHash, null, $name, $email, false, $sharedVerificationToken);

            return [
                'device_id' => $this->db->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'token' => $token,
                'email_verified' => false,
                'verification_token' => $sharedVerificationToken,
                'requires_verification' => false,
                'reason' => 'email_exists_unverified'
            ];

        } else {
            // Completely new email - create verified device immediately
            // Create identity first
            $identityId = $this->identityModel->create($email, $name);

            // Create verified device session linked to identity
            $this->createDeviceSession($tokenHash, $identityId, $name, $email, true, null);

            return [
                'device_id' => $this->db->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'token' => $token,
                'email_verified' => true,
                'verification_token' => null,
                'requires_verification' => false,
                'reason' => 'new_email'
            ];
        }
    }

    /**
     * Create a device session record
     */
    private function createDeviceSession($tokenHash, $identityId, $name, $email, $verified, $verificationToken) {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $this->db->execute(
            "INSERT INTO device_sessions
             (device_token_hash, guest_identity_id, device_fingerprint, ip_address, name, email, email_verified, verification_token)
             VALUES (:device_token_hash, :guest_identity_id, :device_fingerprint, :ip_address, :name, :email, :email_verified, :verification_token)",
            [
                ':device_token_hash' => $tokenHash,
                ':guest_identity_id' => $identityId,
                ':device_fingerprint' => $userAgent,
                ':ip_address' => $ipAddress,
                ':name' => $name,
                ':email' => $email,
                ':email_verified' => $verified,
                ':verification_token' => $verificationToken
            ]
        );
    }

    /**
     * Get all device sessions with a specific email
     */
    public function getDevicesByEmail($email) {
        return $this->db->query(
            "SELECT * FROM device_sessions WHERE email = :email",
            [':email' => $email]
        );
    }

    /**
     * Get device session by token
     */
    public function verifyToken($token) {
        $payload = JWT::verify($token);

        if (!$payload) {
            return null;
        }

        $tokenHash = JWT::hash($token);

        // Get device session
        $device = $this->db->queryOne(
            "SELECT ds.*, gi.canonical_name as identity_name, gi.verified_email as identity_email
             FROM device_sessions ds
             LEFT JOIN guest_identities gi ON ds.guest_identity_id = gi.id
             WHERE ds.device_token_hash = :device_token_hash",
            [':device_token_hash' => $tokenHash]
        );

        if (!$device) {
            return null;
        }

        // Update last active
        $this->updateLastActive($device['id']);

        return $device;
    }

    /**
     * Verify email and link device to identity
     * This can be called multiple times with the same verification token on different devices
     */
    public function verifyEmailAndLinkDevice($verificationToken, $currentDeviceToken = null) {
        // Find all devices with this verification token
        $devices = $this->db->query(
            "SELECT * FROM device_sessions WHERE verification_token = :verification_token",
            [':verification_token' => $verificationToken]
        );

        if (empty($devices)) {
            // Check if identity has this token
            $identity = $this->identityModel->getByVerificationToken($verificationToken);
            if (!$identity) {
                return false;
            }

            // If current device token provided, verify just that device
            if ($currentDeviceToken) {
                $tokenHash = JWT::hash($currentDeviceToken);
                $device = $this->db->queryOne(
                    "SELECT * FROM device_sessions WHERE device_token_hash = :token_hash AND email = :email",
                    [':token_hash' => $tokenHash, ':email' => $identity['verified_email']]
                );

                if ($device) {
                    $this->identityModel->linkDevice($identity['id'], $device['id']);
                    return true;
                }
            }
            return false;
        }

        $email = $devices[0]['email'];

        // Get or create identity for this email
        $identity = $this->identityModel->getByEmail($email);

        if (!$identity) {
            // Create new identity
            $identityId = $this->identityModel->create($email, $devices[0]['name']);
            $identity = $this->identityModel->getById($identityId);
        }

        // If current device token is provided, only verify that specific device
        if ($currentDeviceToken) {
            $tokenHash = JWT::hash($currentDeviceToken);
            $currentDevice = $this->db->queryOne(
                "SELECT * FROM device_sessions WHERE device_token_hash = :token_hash",
                [':token_hash' => $tokenHash]
            );

            if ($currentDevice && $currentDevice['verification_token'] === $verificationToken) {
                // Verify and link this specific device
                $this->identityModel->linkDevice($identity['id'], $currentDevice['id']);
            }
        } else {
            // No specific device - link all devices with this verification token
            foreach ($devices as $device) {
                $this->identityModel->linkDevice($identity['id'], $device['id']);
            }
        }

        // Clear verification token from identity if all devices are verified
        $unverifiedDevices = $this->db->query(
            "SELECT * FROM device_sessions WHERE email = :email AND email_verified = FALSE",
            [':email' => $email]
        );

        if (empty($unverifiedDevices)) {
            $this->identityModel->clearVerificationToken($identity['id']);
        }

        return true;
    }

    /**
     * Get device session by ID
     */
    public function getDeviceById($id) {
        return $this->db->queryOne(
            "SELECT * FROM device_sessions WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Update last active timestamp
     */
    public function updateLastActive($deviceId) {
        $this->db->execute(
            "UPDATE device_sessions SET last_active_at = CURRENT_TIMESTAMP WHERE id = :device_id",
            [':device_id' => $deviceId]
        );
    }

    /**
     * Revoke a specific device session
     */
    public function revokeDevice($tokenHash) {
        return $this->db->execute(
            "DELETE FROM device_sessions WHERE device_token_hash = :device_token_hash",
            [':device_token_hash' => $tokenHash]
        );
    }

    /**
     * Revoke all device sessions for an identity
     */
    public function revokeAllDevicesForIdentity($identityId) {
        return $this->db->execute(
            "DELETE FROM device_sessions WHERE guest_identity_id = :identity_id",
            [':identity_id' => $identityId]
        );
    }

    /**
     * Get all device sessions for an identity
     */
    public function getDevicesByIdentity($identityId) {
        return $this->db->query(
            "SELECT id, name, email, device_fingerprint, ip_address, email_verified, last_active_at, created_at
             FROM device_sessions
             WHERE guest_identity_id = :identity_id
             ORDER BY last_active_at DESC",
            [':identity_id' => $identityId]
        );
    }

    /**
     * Update device name
     */
    public function updateDeviceName($deviceId, $name) {
        return $this->db->execute(
            "UPDATE device_sessions SET name = :name WHERE id = :device_id",
            [':name' => $name, ':device_id' => $deviceId]
        );
    }

    /**
     * Get all device sessions (for admin)
     */
    public function getAllDevices($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT ds.*, gi.canonical_name as identity_name
             FROM device_sessions ds
             LEFT JOIN guest_identities gi ON ds.guest_identity_id = gi.id
             ORDER BY ds.last_active_at DESC
             LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Count total device sessions
     */
    public function getTotalDeviceCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM device_sessions");
        return $result['count'];
    }

    /**
     * Legacy method for backward compatibility with existing code
     * Maps to getDevicesByEmail for now
     */
    public function getByEmail($email) {
        $devices = $this->getDevicesByEmail($email);
        return !empty($devices) ? $devices[0] : null;
    }

    /**
     * Legacy method - maps to getDeviceById
     */
    public function getById($id) {
        return $this->getDeviceById($id);
    }
}
