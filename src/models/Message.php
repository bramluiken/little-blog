<?php

/**
 * Message Model
 *
 * Handles private messages between admin and guests
 */
class Message {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new message
     */
    public function create($guestId, $fromGuest, $content, $subject = null, $parentMessageId = null, $emailMessageId = null) {
        if (empty(trim($content))) {
            throw new Exception("Message content cannot be empty");
        }

        $this->db->execute(
            "INSERT INTO messages (guest_id, from_guest, subject, content, parent_message_id, email_message_id)
             VALUES (:guest_id, :from_guest, :subject, :content, :parent_message_id, :email_message_id)",
            [':guest_id' => $guestId, ':from_guest' => $fromGuest, ':subject' => $subject, ':content' => $content, ':parent_message_id' => $parentMessageId, ':email_message_id' => $emailMessageId]
        );

        return $this->db->lastInsertId();
    }

    /**
     * Get messages for a conversation (thread)
     */
    public function getConversation($guestId, $page = 1, $perPage = 50) {
        $offset = ($page - 1) * $perPage;

        return $this->db->query(
            "SELECT m.*, g.name as guest_name, g.email as guest_email
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             WHERE m.guest_id = :guest_id
             ORDER BY m.created_at ASC
             LIMIT :per_page OFFSET :offset",
            [':guest_id' => $guestId, ':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Get all conversations (for admin inbox)
     */
    public function getAllConversations($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        // Get the latest message from each guest
        return $this->db->query(
            "SELECT DISTINCT ON (m.guest_id)
                m.id, m.guest_id, m.from_guest, m.subject, m.content, m.read_at, m.created_at,
                g.name as guest_name, g.email as guest_email,
                (SELECT COUNT(*) FROM messages WHERE guest_id = m.guest_id AND from_guest = TRUE AND read_at IS NULL) as unread_count
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             ORDER BY m.guest_id, m.created_at DESC
             LIMIT :per_page OFFSET :offset",
            [':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Get a single message by ID
     */
    public function getById($id) {
        return $this->db->queryOne(
            "SELECT m.*, g.name as guest_name, g.email as guest_email
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             WHERE m.id = :id",
            [':id' => $id]
        );
    }

    /**
     * Get message by email message ID
     */
    public function getByEmailMessageId($emailMessageId) {
        return $this->db->queryOne(
            "SELECT m.*, g.name as guest_name, g.email as guest_email
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             WHERE m.email_message_id = :email_message_id",
            [':email_message_id' => $emailMessageId]
        );
    }

    /**
     * Mark message as read
     */
    public function markAsRead($id) {
        return $this->db->execute(
            "UPDATE messages SET read_at = CURRENT_TIMESTAMP WHERE id = :id AND read_at IS NULL",
            [':id' => $id]
        );
    }

    /**
     * Mark all messages in conversation as read
     */
    public function markConversationAsRead($guestId) {
        return $this->db->execute(
            "UPDATE messages SET read_at = CURRENT_TIMESTAMP WHERE guest_id = :guest_id AND from_guest = TRUE AND read_at IS NULL",
            [':guest_id' => $guestId]
        );
    }

    /**
     * Get unread message count
     */
    public function getUnreadCount() {
        $result = $this->db->queryOne(
            "SELECT COUNT(*) as count FROM messages WHERE from_guest = TRUE AND read_at IS NULL"
        );
        return $result['count'];
    }

    /**
     * Get unread messages for a guest
     */
    public function getUnreadForGuest($guestId) {
        return $this->db->query(
            "SELECT m.*, g.name as guest_name, g.email as guest_email
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             WHERE m.guest_id = :guest_id AND m.from_guest = FALSE AND m.read_at IS NULL
             ORDER BY m.created_at DESC",
            [':guest_id' => $guestId]
        );
    }

    /**
     * Delete a message
     */
    public function delete($id) {
        return $this->db->execute(
            "DELETE FROM messages WHERE id = :id",
            [':id' => $id]
        );
    }

    /**
     * Search messages
     */
    public function search($query, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;
        $searchPattern = '%' . $query . '%';

        return $this->db->query(
            "SELECT m.*, g.name as guest_name, g.email as guest_email
             FROM messages m
             JOIN guests g ON m.guest_id = g.id
             WHERE m.content ILIKE :search_pattern OR m.subject ILIKE :search_pattern
             ORDER BY m.created_at DESC
             LIMIT :per_page OFFSET :offset",
            [':search_pattern' => $searchPattern, ':per_page' => $perPage, ':offset' => $offset]
        );
    }

    /**
     * Get message thread (parent and all children)
     */
    public function getThread($messageId) {
        // First, find the root message
        $message = $this->getById($messageId);

        if (!$message) {
            return [];
        }

        $rootId = $message['parent_message_id'] ?? $messageId;

        // Get all messages in thread
        return $this->db->query(
            "WITH RECURSIVE thread AS (
                SELECT * FROM messages WHERE id = :root_id
                UNION ALL
                SELECT m.* FROM messages m
                INNER JOIN thread t ON m.parent_message_id = t.id
            )
            SELECT t.*, g.name as guest_name, g.email as guest_email
            FROM thread t
            JOIN guests g ON t.guest_id = g.id
            ORDER BY t.created_at ASC",
            [':root_id' => $rootId]
        );
    }

    /**
     * Count total messages
     */
    public function getTotalCount() {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM messages");
        return $result['count'];
    }

    /**
     * Count conversations (unique guests)
     */
    public function getConversationCount() {
        $result = $this->db->queryOne("SELECT COUNT(DISTINCT guest_id) as count FROM messages");
        return $result['count'];
    }
}
