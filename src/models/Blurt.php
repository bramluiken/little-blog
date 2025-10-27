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
            "SELECT b.*, u.username
             FROM blurts b
             JOIN users u ON b.user_id = u.id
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
            "SELECT b.*, u.username
             FROM blurts b
             JOIN users u ON b.user_id = u.id
             WHERE b.id = :id",
            [':id' => $id]
        );
    }

    /**
     * Create a new blurt
     */
    public function create($userId, $content) {
        if (empty(trim($content))) {
            throw new Exception("Blurt content cannot be empty");
        }

        $this->db->execute(
            "INSERT INTO blurts (user_id, content) VALUES (:user_id, :content)",
            [':user_id' => $userId, ':content' => $content]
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
     * Get blurts by user ID
     */
    public function getByUserId($userId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT b.*, u.username
             FROM blurts b
             JOIN users u ON b.user_id = u.id
             WHERE b.user_id = :user_id
             ORDER BY b.created_at DESC
             LIMIT :limit OFFSET :offset",
            [':user_id' => $userId, ':limit' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Search blurts by content
     */
    public function search($query, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;
        $searchPattern = '%' . $query . '%';

        return $this->db->query(
            "SELECT b.*, u.username
             FROM blurts b
             JOIN users u ON b.user_id = u.id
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
            "SELECT b.*, u.username
             FROM blurts b
             JOIN users u ON b.user_id = u.id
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
     * Check if user owns a blurt
     */
    public function isOwner($blurtId, $userId) {
        $blurt = $this->db->queryOne(
            "SELECT user_id FROM blurts WHERE id = :id",
            [':id' => $blurtId]
        );

        return $blurt && $blurt['user_id'] == $userId;
    }

    /**
     * Get statistics
     */
    public function getStats() {
        $totalBlurts = $this->db->queryOne("SELECT COUNT(*) as count FROM blurts");
        $totalUsers = $this->db->queryOne("SELECT COUNT(*) as count FROM users");
        $latestBlurt = $this->db->queryOne(
            "SELECT created_at FROM blurts ORDER BY created_at DESC LIMIT 1"
        );

        return [
            'total_blurts' => $totalBlurts['count'],
            'total_users' => $totalUsers['count'],
            'latest_blurt' => $latestBlurt['created_at'] ?? null
        ];
    }
}
