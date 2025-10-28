<?php

/**
 * Identity Model
 *
 * Represents a unified identity across multiple verified devices
 * Supports both guest users and admin users (differentiated by is_admin flag)
 * When devices with the same email are verified, they share a single identity
 */
class Identity {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new identity (guest or admin)
     */
    public function create($email, $name, $verificationToken = null, $isAdmin = false) {
        $this->db->execute(
            "INSERT INTO identities (verified_email, canonical_name, verification_token, is_admin)
             VALUES (:verified_email, :canonical_name, :verification_token, :is_admin)",
            [
                ':verified_email' => $email,
                ':canonical_name' => $name,
                ':verification_token' => $verificationToken,
                ':is_admin' => $isAdmin
            ]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Create an admin identity
     */
    public function createAdmin($email, $name, $verificationToken) {
        return $this->create($email, $name, $verificationToken, true);
    }

    /**
     * Get identity by email
     */
    public function getByEmail($email) {
        return $this->db->queryOne(
            "SELECT * FROM identities WHERE verified_email = :verified_email",
            [':verified_email' => $email]
        );
    }

    /**
     * Get identity by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT * FROM identities WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Get identity by verification token
     */
    public function getByVerificationToken($token) {
        return $this->db->queryOne(
            "SELECT * FROM identities WHERE verification_token = :verification_token",
            [':verification_token' => $token]
        );
    }

    /**
     * Check if identity is an admin
     */
    public function isAdmin($identityId) {
        $identity = $this->getById($identityId);
        return $identity && $identity['is_admin'];
    }

    /**
     * Promote identity to admin
     */
    public function promoteToAdmin($identityId) {
        return $this->db->execute(
            "UPDATE identities SET is_admin = TRUE WHERE id = :id",
            [':id' => $identityId]
        );
    }

    /**
     * Demote identity from admin
     */
    public function demoteFromAdmin($identityId) {
        return $this->db->execute(
            "UPDATE identities SET is_admin = FALSE WHERE id = :id",
            [':id' => $identityId]
        );
    }

    /**
     * Get all admin identities
     */
    public function getAllAdmins($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM identities WHERE is_admin = TRUE ORDER BY created_at DESC LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Count total admin identities
     */
    public function getAdminCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM identities WHERE is_admin = TRUE");
        return $result['count'];
    }

    /**
     * Check if any admin exists (for installer)
     */
    public function hasAnyAdmin() {
        return $this->getAdminCount() > 0;
    }

    /**
     * Link a device session to this identity
     */
    public function linkDevice($identityId, $deviceSessionId) {
        return $this->db->execute(
            "UPDATE device_sessions
             SET identity_id = :identity_id, email_verified = TRUE, verification_token = NULL
             WHERE id = :device_id",
            [
                ':identity_id' => $identityId,
                ':device_id' => $deviceSessionId
            ]
        );
    }

    /**
     * Link all devices with matching verified email to this identity
     */
    public function linkAllDevicesWithEmail($identityId, $email) {
        return $this->db->execute(
            "UPDATE device_sessions
             SET identity_id = :identity_id, email_verified = TRUE, verification_token = NULL
             WHERE email = :email AND email_verified = TRUE",
            [
                ':identity_id' => $identityId,
                ':email' => $email
            ]
        );
    }

    /**
     * Clear verification token after successful verification
     */
    public function clearVerificationToken($identityId) {
        return $this->db->execute(
            "UPDATE identities SET verification_token = NULL WHERE id = :id",
            [':id' => $identityId]
        );
    }

    /**
     * Get all device sessions linked to this identity
     */
    public function getDevices($identityId) {
        return $this->db->query(
            "SELECT id, name, email, device_fingerprint, ip_address, email_verified, last_active_at, created_at
             FROM device_sessions
             WHERE identity_id = :identity_id
             ORDER BY last_active_at DESC",
            [':identity_id' => $identityId]
        );
    }

    /**
     * Update canonical name
     */
    public function updateName($identityId, $name) {
        return $this->db->execute(
            "UPDATE identities SET canonical_name = :name WHERE id = :id",
            [':name' => $name, ':id' => $identityId]
        );
    }

    /**
     * Delete an identity and all its device sessions
     */
    public function delete($identityId) {
        return $this->db->execute(
            "DELETE FROM identities WHERE id = :id",
            [':id' => $identityId]
        );
    }

    /**
     * Count total identities
     */
    public function getTotalCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM identities");
        return $result['count'];
    }

    /**
     * Get all identities (for admin dashboard)
     */
    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM identities ORDER BY is_admin DESC, created_at DESC LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Get all guest identities (non-admin)
     */
    public function getAllGuests($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM identities WHERE is_admin = FALSE ORDER BY created_at DESC LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }
}
