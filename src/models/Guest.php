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
            return $existing;
        }

        // Generate JWT token
        $token = JWT::encode([
            'email' => $email,
            'name' => $name,
            'type' => 'guest'
        ]);

        $tokenHash = JWT::hash($token);
        $verificationToken = bin2hex(random_bytes(32));

        $this->db->execute(
            "INSERT INTO guests (name, email, jwt_token_hash, verification_token)
             VALUES ($1, $2, $3, $4)",
            [$name, $email, $tokenHash, $verificationToken]
        );

        $guestId = $this->db->lastInsertId();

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
            "SELECT * FROM guests WHERE email = $1",
            [$email]
        );
    }

    /**
     * Get guest by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT * FROM guests WHERE id = $1",
            [$id]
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

        // Get guest from database
        $guest = $this->db->queryOne(
            "SELECT * FROM guests WHERE jwt_token_hash = $1",
            [$tokenHash]
        );

        if (!$guest) {
            return null;
        }

        // Update last active timestamp
        $this->updateLastActive($guest['id']);

        return $guest;
    }

    /**
     * Update last active timestamp
     */
    public function updateLastActive($guestId) {
        $this->db->execute(
            "UPDATE guests SET last_active_at = CURRENT_TIMESTAMP WHERE id = $1",
            [$guestId]
        );
    }

    /**
     * Verify email with verification token
     */
    public function verifyEmail($verificationToken) {
        $guest = $this->db->queryOne(
            "SELECT * FROM guests WHERE verification_token = $1",
            [$verificationToken]
        );

        if (!$guest) {
            return false;
        }

        $this->db->execute(
            "UPDATE guests SET email_verified = TRUE, verification_token = NULL WHERE id = $1",
            [$guest['id']]
        );

        return true;
    }

    /**
     * Refresh JWT token for a guest
     */
    public function refreshToken($guestId) {
        $guest = $this->getById($guestId);

        if (!$guest) {
            return null;
        }

        // Generate new token
        $token = JWT::encode([
            'email' => $guest['email'],
            'name' => $guest['name'],
            'type' => 'guest',
            'id' => $guest['id']
        ]);

        $tokenHash = JWT::hash($token);

        // Update token hash in database
        $this->db->execute(
            "UPDATE guests SET jwt_token_hash = $1 WHERE id = $2",
            [$tokenHash, $guestId]
        );

        return $token;
    }

    /**
     * Update guest information
     */
    public function update($guestId, $name) {
        return $this->db->execute(
            "UPDATE guests SET name = $1 WHERE id = $2",
            [$name, $guestId]
        );
    }

    /**
     * Get all guests (for admin)
     */
    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM guests ORDER BY last_active_at DESC LIMIT $1 OFFSET $2",
            [$perPage, $offset]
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
