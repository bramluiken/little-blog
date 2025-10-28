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
     * @param int $blurtId The blurt being replied to
     * @param int $guestIdentityId The guest identity ID
     * @param string $content Reply content
     * @param int|null $parentReplyId Parent reply ID for nested replies
     * @param int|null $deviceSessionId Optional device session ID
     */
    public function create($blurtId, $guestIdentityId, $content, $parentReplyId = null, $deviceSessionId = null) {
        if (empty(trim($content))) {
            throw new Exception("Reply content cannot be empty");
        }

        $this->db->execute(
            "INSERT INTO replies (blurt_id, guest_identity_id, device_session_id, content, parent_reply_id)
             VALUES (:blurt_id, :guest_identity_id, :device_session_id, :content, :parent_reply_id)",
            [
                ':blurt_id' => $blurtId,
                ':guest_identity_id' => $guestIdentityId,
                ':device_session_id' => $deviceSessionId,
                ':content' => $content,
                ':parent_reply_id' => $parentReplyId
            ]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Get replies for a blurt
     */
    public function getByBlurtId($blurtId, $page = 1, $perPage = 50) {
        $offset = ($page - 1) * $perPage;

        $replies = $this->db->query(
            "SELECT r.*, gi.canonical_name as guest_name, gi.verified_email as guest_email
             FROM replies r
             JOIN guest_identities gi ON r.guest_identity_id = gi.id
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
            "SELECT r.*, gi.canonical_name as guest_name, gi.verified_email as guest_email
             FROM replies r
             JOIN guest_identities gi ON r.guest_identity_id = gi.id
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
     * Check if guest identity owns a reply
     */
    public function isOwner($replyId, $guestIdentityId) {
        $reply = $this->db->queryOne(
            "SELECT guest_identity_id FROM replies WHERE id = :reply_id",
            [':reply_id' => $replyId]
        );

        return $reply && $reply['guest_identity_id'] == $guestIdentityId;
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
            "SELECT r.*, gi.canonical_name as guest_name, gi.verified_email as guest_email, b.content as blurt_content
             FROM replies r
             JOIN guest_identities gi ON r.guest_identity_id = gi.id
             JOIN blurts b ON r.blurt_id = b.id
             ORDER BY r.created_at DESC
             LIMIT :limit",
            [':limit' => $limit]
        );
    }

    /**
     * Get replies by guest identity
     */
    public function getByGuestIdentityId($guestIdentityId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT r.*, b.content as blurt_content
             FROM replies r
             JOIN blurts b ON r.blurt_id = b.id
             WHERE r.guest_identity_id = :guest_identity_id
             ORDER BY r.created_at DESC
             LIMIT :per_page OFFSET :offset",
            [':guest_identity_id' => $guestIdentityId, ':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Legacy method - maps to getByGuestIdentityId
     */
    public function getByGuestId($guestId, $page = 1, $perPage = 20) {
        return $this->getByGuestIdentityId($guestId, $page, $perPage);
    }
}
