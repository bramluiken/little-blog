<?php

/**
 * GuestController
 *
 * Handles guest authentication and registration
 */
class GuestController {
    private $guestModel;
    private $template;
    private $email;

    public function __construct() {
        $this->guestModel = new Guest();
        $this->template = new Template();
        $this->email = new Email();
    }

    /**
     * Show guest registration/login form
     */
    public function showAuth($params) {
        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => false,
                'pageTitle' => 'Guest Access'
            ]);

        echo $this->template->render('guest/auth');
    }

    /**
     * Handle guest authentication (create or send login link)
     */
    public function authenticate($params) {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';

        if (empty($name) || empty($email)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Name and email are required'
            ]);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid email address'
            ]);
            return;
        }

        try {
            // Create or get existing guest
            $guest = $this->guestModel->createOrGet($name, $email);

            // Send authentication email
            $this->email->sendGuestAuthLink($guest, $guest['token']);

            echo json_encode([
                'success' => true,
                'message' => 'Check your email for a login link!'
            ]);
        } catch (Exception $e) {
            error_log('Guest auth error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }

    /**
     * Handle authentication via token (from email link)
     */
    public function authWithToken($params) {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            http_response_code(400);
            echo "Invalid token";
            return;
        }

        $guest = $this->guestModel->verifyToken($token);

        if (!$guest) {
            http_response_code(401);
            $this->template
                ->setLayout('main')
                ->with([
                    'error' => 'Invalid or expired token. Please request a new login link.',
                    'isLoggedIn' => false
                ]);

            echo $this->template->render('guest/auth');
            return;
        }

        // Redirect to home with token in URL or store in session
        // For stateless JWT, we'll redirect with success message
        Router::redirect('/?guest_token=' . urlencode($token));
    }

    /**
     * Verify guest email
     */
    public function verifyEmail($params) {
        $verificationToken = $_GET['token'] ?? '';

        if (empty($verificationToken)) {
            http_response_code(400);
            echo "Invalid verification token";
            return;
        }

        $success = $this->guestModel->verifyEmail($verificationToken);

        $this->template
            ->setLayout('main')
            ->with([
                'success' => $success ? 'Email verified successfully!' : null,
                'error' => !$success ? 'Invalid verification token' : null,
                'isLoggedIn' => false
            ]);

        echo $this->template->render('guest/verified');
    }

    /**
     * Get current guest from JWT token (helper for other controllers)
     */
    public static function getCurrentGuest() {
        // Check for token in Authorization header
        $headers = getallheaders();
        $token = null;

        if (isset($headers['Authorization'])) {
            $matches = [];
            if (preg_match('/Bearer\s+(.*)$/i', $headers['Authorization'], $matches)) {
                $token = $matches[1];
            }
        }

        // Fallback to query parameter
        if (!$token && isset($_GET['guest_token'])) {
            $token = $_GET['guest_token'];
        }

        // Fallback to POST parameter
        if (!$token && isset($_POST['guest_token'])) {
            $token = $_POST['guest_token'];
        }

        if (!$token) {
            return null;
        }

        $guestModel = new Guest();
        return $guestModel->verifyToken($token);
    }

    /**
     * Require guest authentication
     */
    public static function requireGuestAuth() {
        $guest = self::getCurrentGuest();

        if (!$guest) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Unauthorized',
                'message' => 'Guest authentication required'
            ]);
            exit;
        }

        return $guest;
    }
}
