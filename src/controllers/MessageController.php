<?php

/**
 * MessageController
 *
 * Handles private messages between admin and guests
 */
class MessageController {
    private $messageModel;
    private $auth;
    private $email;
    private $template;

    public function __construct() {
        $this->messageModel = new Message();
        $this->auth = null;
        $this->email = new Email();
        $this->template = new Template();
    }

    /**
     * Show admin inbox (all conversations)
     */
    public function inbox($params) {
        $thisAdminAuth::requireAdminAuth();

        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $conversations = $this->messageModel->getAllConversations($page);
        $unreadCount = $this->messageModel->getUnreadCount();

        $this->template
            ->setLayout('main')
            ->with([
                'conversations' => $conversations,
                'unreadCount' => $unreadCount,
                'currentPage' => $page,
                'isLoggedIn' => true,
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? ""
            ]);

        echo $this->template->render('messages/inbox');
    }

    /**
     * Show conversation with a specific guest
     */
    public function conversation($params) {
        $thisAdminAuth::requireAdminAuth();

        $guestId = $params['guestId'] ?? null;

        if (!$guestId) {
            http_response_code(400);
            echo "Invalid guest ID";
            return;
        }

        $messages = $this->messageModel->getConversation($guestId);

        // Mark messages as read
        $this->messageModel->markConversationAsRead($guestId);

        $this->template
            ->setLayout('main')
            ->with([
                'messages' => $messages,
                'guestId' => $guestId,
                'isLoggedIn' => true,
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                'csrfToken' => $this->auth->generateCsrfToken()
            ]);

        echo $this->template->render('messages/conversation');
    }

    /**
     * Send a message from guest to admin
     */
    public function sendFromGuest($params) {
        $guest = GuestController::requireGuestAuth();

        $content = $_POST['content'] ?? '';
        $subject = $_POST['subject'] ?? null;

        if (empty(trim($content))) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Message content is required'
            ]);
            return;
        }

        try {
            $messageId = $this->messageModel->create(
                $guest['id'],
                true, // from_guest
                $content,
                $subject
            );

            $message = $this->messageModel->getById($messageId);

            // Send email notification to admin
            $this->email->sendNewMessageNotification($message);

            echo json_encode([
                'success' => true,
                'message' => 'Message sent successfully',
                'data' => $message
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
     * Send a reply from admin to guest
     */
    public function sendFromAdmin($params) {
        $thisAdminAuth::requireAdminAuth();

        // Verify CSRF token
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid CSRF token'
            ]);
            return;
        }

        $guestId = $_POST['guest_id'] ?? null;
        $content = $_POST['content'] ?? '';
        $parentMessageId = $_POST['parent_message_id'] ?? null;

        if (!$guestId || empty(trim($content))) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Guest ID and content are required'
            ]);
            return;
        }

        try {
            $messageId = $this->messageModel->create(
                $guestId,
                false, // from_guest = false (from admin)
                $content,
                null,
                $parentMessageId
            );

            $message = $this->messageModel->getById($messageId);

            // Send email to guest
            $this->email->sendMessageReply($message, $content);

            echo json_encode([
                'success' => true,
                'message' => 'Reply sent successfully',
                'data' => $message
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
     * View messages for guest (using JWT token)
     */
    public function guestView($params) {
        $guest = GuestController::getCurrentGuest();

        if (!$guest) {
            http_response_code(401);
            echo "Unauthorized. Please use the link from your email.";
            return;
        }

        $messages = $this->messageModel->getConversation($guest['id']);

        $this->template
            ->setLayout('main')
            ->with([
                'messages' => $messages,
                'guest' => $guest,
                'guestToken' => $_GET['token'] ?? '',
                'isLoggedIn' => false
            ]);

        echo $this->template->render('messages/guest-view');
    }

    /**
     * Show message compose form for guests
     */
    public function composeForm($params) {
        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => false
            ]);

        echo $this->template->render('messages/compose');
    }
}
