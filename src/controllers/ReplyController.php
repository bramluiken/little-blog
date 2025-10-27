<?php

/**
 * ReplyController
 *
 * Handles public replies to blurts
 */
class ReplyController {
    private $replyModel;
    private $blurtModel;
    private $email;

    public function __construct() {
        $this->replyModel = new Reply();
        $this->blurtModel = new Blurt();
        $this->email = new Email();
    }

    /**
     * Create a new reply
     */
    public function store($params) {
        // Require guest authentication
        $guest = GuestController::requireGuestAuth();

        $blurtId = $_POST['blurt_id'] ?? null;
        $content = $_POST['content'] ?? '';
        $parentReplyId = $_POST['parent_reply_id'] ?? null;

        if (!$blurtId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Blurt ID is required'
            ]);
            return;
        }

        // Check if blurt exists
        $blurt = $this->blurtModel->getById($blurtId);
        if (!$blurt) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Blurt not found'
            ]);
            return;
        }

        try {
            $replyId = $this->replyModel->create($blurtId, $guest['id'], $content, $parentReplyId);
            $reply = $this->replyModel->getById($replyId);

            // Send email notification to admin
            $this->email->sendNewReplyNotification($reply, $blurt);

            echo json_encode([
                'success' => true,
                'message' => 'Reply posted successfully',
                'reply' => $reply
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update a reply
     */
    public function update($params) {
        $guest = GuestController::requireGuestAuth();

        $replyId = $params['id'] ?? null;
        $content = $_POST['content'] ?? '';

        if (!$replyId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Reply ID is required'
            ]);
            return;
        }

        // Check ownership
        if (!$this->replyModel->isOwner($replyId, $guest['id'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'You do not have permission to edit this reply'
            ]);
            return;
        }

        try {
            $this->replyModel->update($replyId, $content);
            $reply = $this->replyModel->getById($replyId);

            echo json_encode([
                'success' => true,
                'message' => 'Reply updated successfully',
                'reply' => $reply
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Delete a reply
     */
    public function destroy($params) {
        $guest = GuestController::requireGuestAuth();

        $replyId = $params['id'] ?? null;

        if (!$replyId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Reply ID is required'
            ]);
            return;
        }

        // Check ownership
        if (!$this->replyModel->isOwner($replyId, $guest['id'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'You do not have permission to delete this reply'
            ]);
            return;
        }

        $this->replyModel->delete($replyId);

        echo json_encode([
            'success' => true,
            'message' => 'Reply deleted successfully'
        ]);
    }

    /**
     * Get replies for a blurt (API endpoint)
     */
    public function index($params) {
        $blurtId = $_GET['blurt_id'] ?? null;

        if (!$blurtId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Blurt ID is required'
            ]);
            return;
        }

        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $replies = $this->replyModel->getByBlurtId($blurtId, $page);

        echo json_encode([
            'success' => true,
            'replies' => $replies,
            'count' => $this->replyModel->countByBlurtId($blurtId)
        ]);
    }
}
