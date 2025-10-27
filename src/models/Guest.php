<?php

/**
 * Guest Model
 *
 * Handles JWT-authenticated guest users
 */
class Guest {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new guest or get existing one
     */
    public function createOrGet($name, $email) {
        // Check if guest already exists
        $existing = $this->getByEmail($email);

        if ($existing) {
            // Create a new session for existing guest
            $token = $this->createSession($existing['id']);
            return [
                'id' => $existing['id'],
                'name' => $existing['name'],
                'email' => $existing['email'],
                'token' => $token,
                'verification_token' => null,
                'email_verified' => $existing['email_verified']
            ];
        }

        // Generate JWT token with unique session ID
        $token = JWT::encode([
            'email' => $email,
            'name' => $name,
            'type' => 'guest',
            'session_id' => bin2hex(random_bytes(16)),
            'issued_at' => time()
        ]);

        $tokenHash = JWT::hash($token);
        $verificationToken = bin2hex(random_bytes(32));

        $this->db->execute(
            "INSERT INTO guests (name, email, jwt_token_hash, verification_token)
             VALUES (:name, :email, :jwt_token_hash, :verification_token)",
            [':name' => $name, ':email' => $email, ':jwt_token_hash' => $tokenHash, ':verification_token' => $verificationToken]
        );

        $guestId = $this->db->lastInsertId();

        // Create initial session for new guest
        $this->storeSession($guestId, $tokenHash);

        return [
            'id' => $guestId,
            'name' => $name,
            'email' => $email,
            'token' => $token,
            'verification_token' => $verificationToken,
            'email_verified' => false
        ];
    }

    /**
     * Get guest by email
     */
    public function getByEmail($email) {
        return $this->db->queryOne(
            "SELECT * FROM guests WHERE email = :email",
            [':email' => $email]
        );
    }

    /**
     * Get guest by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT * FROM guests WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Verify JWT token and return guest data
     */
    public function verifyToken($token) {
        $payload = JWT::verify($token);

        if (!$payload) {
            return null;
        }

        $tokenHash = JWT::hash($token);

        // Check if session exists
        $session = $this->db->queryOne(
            "SELECT gs.*, g.*
             FROM guest_sessions gs
             JOIN guests g ON gs.guest_id = g.id
             WHERE gs.jwt_token_hash = :jwt_token_hash",
            [':jwt_token_hash' => $tokenHash]
        );

        if (!$session) {
            // Fallback: Check old jwt_token_hash column for backwards compatibility
            $guest = $this->db->queryOne(
                "SELECT * FROM guests WHERE jwt_token_hash = :jwt_token_hash",
                [':jwt_token_hash' => $tokenHash]
            );

            if (!$guest) {
                return null;
            }

            // Migrate old token to sessions table
            $this->storeSession($guest['id'], $tokenHash);
            $this->updateSessionActivity($tokenHash);
            return $guest;
        }

        // Update session activity
        $this->updateSessionActivity($tokenHash);

        return $session;
    }

    /**
     * Update last active timestamp
     */
    public function updateLastActive($guestId) {
        $this->db->execute(
            "UPDATE guests SET last_active_at = CURRENT_TIMESTAMP WHERE id = :guest_id",
            [':guest_id' => $guestId]
        );
    }

    /**
     * Verify email with verification token
     */
    public function verifyEmail($verificationToken) {
        $guest = $this->db->queryOne(
            "SELECT * FROM guests WHERE verification_token = :verification_token",
            [':verification_token' => $verificationToken]
        );

        if (!$guest) {
            return false;
        }

        $this->db->execute(
            "UPDATE guests SET email_verified = TRUE, verification_token = NULL WHERE id = :id",
            [':id' => $guest['id']]
        );

        return true;
    }

    /**
     * Refresh JWT token for a guest (creates new session)
     */
    public function refreshToken($guestId) {
        $guest = $this->getById($guestId);

        if (!$guest) {
            return null;
        }

        // Create a new session instead of updating
        return $this->createSession($guestId);
    }

    /**
     * Create a new session for a guest
     */
    public function createSession($guestId) {
        $guest = $this->getById($guestId);

        if (!$guest) {
            return null;
        }

        // Generate new token with unique session ID
        $token = JWT::encode([
            'email' => $guest['email'],
            'name' => $guest['name'],
            'type' => 'guest',
            'id' => $guest['id'],
            'session_id' => bin2hex(random_bytes(16)), // Unique per session
            'issued_at' => time()
        ]);

        $tokenHash = JWT::hash($token);

        // Store session
        $this->storeSession($guestId, $tokenHash);

        return $token;
    }

    /**
     * Store a session in the guest_sessions table
     */
    private function storeSession($guestId, $tokenHash) {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $this->db->execute(
            "INSERT INTO guest_sessions (guest_id, jwt_token_hash, user_agent, ip_address)
             VALUES (:guest_id, :jwt_token_hash, :user_agent, :ip_address)
             ON CONFLICT (jwt_token_hash) DO NOTHING",
            [
                ':guest_id' => $guestId,
                ':jwt_token_hash' => $tokenHash,
                ':user_agent' => $userAgent,
                ':ip_address' => $ipAddress
            ]
        );
    }

    /**
     * Update session activity timestamp
     */
    private function updateSessionActivity($tokenHash) {
        $this->db->execute(
            "UPDATE guest_sessions SET last_active_at = CURRENT_TIMESTAMP WHERE jwt_token_hash = :jwt_token_hash",
            [':jwt_token_hash' => $tokenHash]
        );
    }

    /**
     * Revoke a specific session
     */
    public function revokeSession($tokenHash) {
        return $this->db->execute(
            "DELETE FROM guest_sessions WHERE jwt_token_hash = :jwt_token_hash",
            [':jwt_token_hash' => $tokenHash]
        );
    }

    /**
     * Revoke all sessions for a guest
     */
    public function revokeAllSessions($guestId) {
        return $this->db->execute(
            "DELETE FROM guest_sessions WHERE guest_id = :guest_id",
            [':guest_id' => $guestId]
        );
    }

    /**
     * Get all active sessions for a guest
     */
    public function getSessions($guestId) {
        return $this->db->query(
            "SELECT id, user_agent, ip_address, last_active_at, created_at
             FROM guest_sessions
             WHERE guest_id = :guest_id
             ORDER BY last_active_at DESC",
            [':guest_id' => $guestId]
        );
    }

    /**
     * Update guest information
     */
    public function update($guestId, $name) {
        return $this->db->execute(
            "UPDATE guests SET name = :name WHERE id = :guest_id",
            [':name' => $name, ':guest_id' => $guestId]
        );
    }

    /**
     * Get all guests (for admin)
     */
    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM guests ORDER BY last_active_at DESC LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Count total guests
     */
    public function getTotalCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM guests");
        return $result['count'];
    }
}
