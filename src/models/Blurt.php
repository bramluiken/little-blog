<?php

/**
 * Blurt Model
 *
 * Handles all database operations for blurts
 */
class Blurt {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all blurts with pagination
     */
    public function getAll($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $blurts = $this->db->query(
            "SELECT b.*, i.canonical_name, i.verified_email, i.is_admin
             FROM blurts b
             JOIN identities i ON b.identity_id = i.id
             ORDER BY b.created_at DESC
             LIMIT :limit OFFSET :offset",
            [':limit' => $perPage, ':offset' => $offset]
        );

        return $blurts;
    }

    /**
     * Get total count of blurts
     */
    public function getTotalCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM blurts");
        return $result['count'];
    }

    /**
     * Get a single blurt by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT b.*, i.canonical_name, i.verified_email, i.is_admin
             FROM blurts b
             JOIN identities i ON b.identity_id = i.id
             WHERE b.id = :id",
            [':id' => $id]
        );
    }

    /**
     * Create a new blurt
     */
    public function create($identityId, $content) {
        if (empty(trim($content))) {
            throw new Exception("Blurt content cannot be empty");
        }

        $this->db->execute(
            "INSERT INTO blurts (identity_id, content) VALUES (:identity_id, :content)",
            [':identity_id' => $identityId, ':content' => $content]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Update a blurt
     */
    public function update($id, $content) {
        if (empty(trim($content))) {
            throw new Exception("Blurt content cannot be empty");
        }

        return $this->db->execute(
            "UPDATE blurts SET content = :content, updated_at = CURRENT_TIMESTAMP WHERE id = :id",
            [':content' => $content, ':id' => $id]
        );
    }

    /**
     * Delete a blurt
     */
    public function delete($id) {
        return $this->db->execute(
            "DELETE FROM blurts WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Get blurts by identity ID
     */
    public function getByIdentityId($identityId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT b.*, i.canonical_name, i.verified_email, i.is_admin
             FROM blurts b
             JOIN identities i ON b.identity_id = i.id
             WHERE b.identity_id = :identity_id
             ORDER BY b.created_at DESC
             LIMIT :limit OFFSET :offset",
            [':identity_id' => $identityId, ':limit' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Search blurts by content
     */
    public function search($query, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;
        $searchPattern = '%' . $query . '%';

        return $this->db->query(
            "SELECT b.*, i.canonical_name, i.verified_email, i.is_admin
             FROM blurts b
             JOIN identities i ON b.identity_id = i.id
             WHERE b.content ILIKE :pattern
             ORDER BY b.created_at DESC
             LIMIT :limit OFFSET :offset",
            [':pattern' => $searchPattern, ':limit' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Get recent blurts
     */
    public function getRecent($limit = 10) {
        return $this->db->query(
            "SELECT b.*, i.canonical_name, i.verified_email, i.is_admin
             FROM blurts b
             JOIN identities i ON b.identity_id = i.id
             ORDER BY b.created_at DESC
             LIMIT :limit",
            [':limit' => $limit]
        );
    }

    /**
     * Check if a blurt exists
     */
    public function exists($id) {
        $result = $this->db->queryOne(
            "SELECT id FROM blurts WHERE id = :id",
            [':id' => $id]
        );
        return $result !== false;
    }

    /**
     * Check if identity owns a blurt
     */
    public function isOwner($blurtId, $identityId) {
        $blurt = $this->db->queryOne(
            "SELECT identity_id FROM blurts WHERE id = :id",
            [':id' => $blurtId]
        );

        return $blurt && $blurt['identity_id'] == $identityId;
    }

    /**
     * Get statistics
     */
    public function getStats() {
        $totalBlurts = $this->db->queryOne("SELECT COUNT(*) as count FROM blurts");
        $totalIdentities = $this->db->queryOne("SELECT COUNT(*) as count FROM identities");
        $latestBlurt = $this->db->queryOne(
            "SELECT created_at FROM blurts ORDER BY created_at DESC LIMIT 1"
        );

        return [
            'total_blurts' => $totalBlurts['count'],
            'total_identities' => $totalIdentities['count'],
            'latest_blurt' => $latestBlurt['created_at'] ?? null
        ];
    }
}
