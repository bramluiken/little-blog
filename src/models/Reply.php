<?php

/**
 * Reply Model
 *
 * Handles public replies to blurts
 */
class Reply {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new reply
     */
    public function create($blurtId, $guestId, $content, $parentReplyId = null) {
        if (empty(trim($content))) {
            throw new Exception("Reply content cannot be empty");
        }

        $this->db->execute(
            "INSERT INTO replies (blurt_id, guest_id, content, parent_reply_id)
             VALUES (:blurt_id, :guest_id, :content, :parent_reply_id)",
            [':blurt_id' => $blurtId, ':guest_id' => $guestId, ':content' => $content, ':parent_reply_id' => $parentReplyId]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Get replies for a blurt
     */
    public function getByBlurtId($blurtId, $page = 1, $perPage = 50) {
        $offset = ($page - 1) * $perPage;

        $replies = $this->db->query(
            "SELECT r.*, g.name as guest_name, g.email as guest_email
             FROM replies r
             JOIN guests g ON r.guest_id = g.id
             WHERE r.blurt_id = :blurt_id
             ORDER BY r.created_at ASC
             LIMIT :per_page OFFSET :offset",
            [':blurt_id' => $blurtId, ':per_page' => $perPage, ':offset' => $offset]
        );

        return $this->buildReplyTree($replies);
    }

    /**
     * Build nested reply tree structure
     */
    private function buildReplyTree($replies) {
        $tree = [];
        $lookup = [];

        // First pass: index all replies by ID
        foreach ($replies as $reply) {
            $reply['replies'] = [];
            $lookup[$reply['id']] = $reply;
        }

        // Second pass: build tree structure
        foreach ($lookup as $id => $reply) {
            if ($reply['parent_reply_id'] === null) {
                $tree[] = &$lookup[$id];
            } else {
                if (isset($lookup[$reply['parent_reply_id']])) {
                    $lookup[$reply['parent_reply_id']]['replies'][] = &$lookup[$id];
                }
            }
        }

        return $tree;
    }

    /**
     * Get a single reply by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT r.*, g.name as guest_name, g.email as guest_email
             FROM replies r
             JOIN guests g ON r.guest_id = g.id
             WHERE r.id = :id",
            [':id' => $id]
        );
    }

    /**
     * Update a reply
     */
    public function update($id, $content) {
        if (empty(trim($content))) {
            throw new Exception("Reply content cannot be empty");
        }

        return $this->db->execute(
            "UPDATE replies SET content = :content WHERE id = :id",
            [':content' => $content, ':id' => $id]
        );
    }

    /**
     * Delete a reply
     */
    public function delete($id) {
        return $this->db->execute(
            "DELETE FROM replies WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Check if guest owns a reply
     */
    public function isOwner($replyId, $guestId) {
        $reply = $this->db->queryOne(
            "SELECT guest_id FROM replies WHERE id = :reply_id",
            [':reply_id' => $replyId]
        );

        return $reply && $reply['guest_id'] == $guestId;
    }

    /**
     * Count replies for a blurt
     */
    public function countByBlurtId($blurtId) {
        $result = $this->db->queryOne(
            "SELECT COUNT(*) as count FROM replies WHERE blurt_id = :blurt_id",
            [':blurt_id' => $blurtId]
        );
        return $result['count'];
    }

    /**
     * Get recent replies across all blurts
     */
    public function getRecent($limit = 10) {
        return $this->db->query(
            "SELECT r.*, g.name as guest_name, g.email as guest_email, b.content as blurt_content
             FROM replies r
             JOIN guests g ON r.guest_id = g.id
             JOIN blurts b ON r.blurt_id = b.id
             ORDER BY r.created_at DESC
             LIMIT :limit",
            [':limit' => $limit]
        );
    }

    /**
     * Get replies by guest
     */
    public function getByGuestId($guestId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT r.*, b.content as blurt_content
             FROM replies r
             JOIN blurts b ON r.blurt_id = b.id
             WHERE r.guest_id = :guest_id
             ORDER BY r.created_at DESC
             LIMIT :per_page OFFSET :offset",
            [':guest_id' => $guestId, ':per_page' => $perPage, ':offset' => $offset]
        );
    }
}
