<?php

/**
 * GuestIdentity Model
 *
 * Represents a unified identity across multiple verified devices
 * When devices with the same email are verified, they share a single identity
 */
class GuestIdentity {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new guest identity
     */
    public function create($email, $name, $verificationToken = null) {
        $this->db->execute(
            "INSERT INTO guest_identities (verified_email, canonical_name, verification_token)
             VALUES (:verified_email, :canonical_name, :verification_token)",
            [
                ':verified_email' => $email,
                ':canonical_name' => $name,
                ':verification_token' => $verificationToken
            ]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Get identity by email
     */
    public function getByEmail($email) {
        return $this->db->queryOne(
            "SELECT * FROM guest_identities WHERE verified_email = :verified_email",
            [':verified_email' => $email]
        );
    }

    /**
     * Get identity by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT * FROM guest_identities WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Get identity by verification token
     */
    public function getByVerificationToken($token) {
        return $this->db->queryOne(
            "SELECT * FROM guest_identities WHERE verification_token = :verification_token",
            [':verification_token' => $token]
        );
    }

    /**
     * Link a device session to this identity
     */
    public function linkDevice($identityId, $deviceSessionId) {
        return $this->db->execute(
            "UPDATE device_sessions
             SET guest_identity_id = :identity_id, email_verified = TRUE, verification_token = NULL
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
             SET guest_identity_id = :identity_id, email_verified = TRUE, verification_token = NULL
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
            "UPDATE guest_identities SET verification_token = NULL WHERE id = :id",
            [':id' => $identityId]
        );
    }

    /**
     * Get all device sessions linked to this identity
     */
    public function getDevices($identityId) {
        return $this->db->query(
            "SELECT id, name, email, device_fingerprint, ip_address, last_active_at, created_at
             FROM device_sessions
             WHERE guest_identity_id = :identity_id
             ORDER BY last_active_at DESC",
            [':identity_id' => $identityId]
        );
    }

    /**
     * Update canonical name
     */
    public function updateName($identityId, $name) {
        return $this->db->execute(
            "UPDATE guest_identities SET canonical_name = :name WHERE id = :id",
            [':name' => $name, ':id' => $identityId]
        );
    }

    /**
     * Count total identities
     */
    public function getTotalCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM guest_identities");
        return $result['count'];
    }

    /**
     * Get all identities (for admin)
     */
    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT * FROM guest_identities ORDER BY created_at DESC LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }
}
