<?php

/**
 * GuestController
 *
 * Handles device-based guest authentication with identity linking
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
     * Handle device authentication
     * Creates device session with conditional verification based on email status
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
            // Create or get device session based on email verification status
            $result = $this->guestModel->createOrGetDeviceSession($name, $email);

            if ($result['requires_verification']) {
                // Email already verified by another device - must verify this device
                $this->email->sendDeviceVerification($result, $result['verification_token']);

                echo json_encode([
                    'success' => true,
                    'device_token' => $result['token'],
                    'email_verified' => false,
                    'requires_verification' => true,
                    'message' => 'This email is already in use. Check your email to verify this device.',
                    'reason' => $result['reason']
                ]);
            } elseif ($result['email_verified']) {
                // New email - verified immediately
                echo json_encode([
                    'success' => true,
                    'device_token' => $result['token'],
                    'email_verified' => true,
                    'requires_verification' => false,
                    'message' => 'Welcome! You can start posting immediately.',
                    'reason' => $result['reason']
                ]);
            } else {
                // Existing unverified email - send verification (optional)
                $this->email->sendDeviceVerification($result, $result['verification_token']);

                echo json_encode([
                    'success' => true,
                    'device_token' => $result['token'],
                    'email_verified' => false,
                    'requires_verification' => false,
                    'message' => 'Check your email for a verification link. You can verify your email on any device.',
                    'reason' => $result['reason']
                ]);
            }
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
     * Handle email verification
     * Can be called on any device with the same verification link
     */
    public function verifyEmail($params) {
        $verificationToken = $_GET['token'] ?? '';
        $deviceToken = $_GET['device_token'] ?? null;

        if (empty($verificationToken)) {
            http_response_code(400);
            $this->template
                ->setLayout('main')
                ->with([
                    'error' => 'Invalid verification token',
                    'isLoggedIn' => false
                ]);
            echo $this->template->render('guest/verified');
            return;
        }

        // Verify email and link device(s) to identity
        $success = $this->guestModel->verifyEmailAndLinkDevice($verificationToken, $deviceToken);

        if ($success) {
            $message = $deviceToken
                ? 'Email verified successfully on this device!'
                : 'Email verified successfully! You can now use this verification link on other devices.';
        } else {
            $message = 'Invalid or expired verification token';
        }

        $this->template
            ->setLayout('main')
            ->with([
                'success' => $success ? $message : null,
                'error' => !$success ? $message : null,
                'isLoggedIn' => false,
                'device_token' => $deviceToken
            ]);

        echo $this->template->render('guest/verified');
    }

    /**
     * Get current guest device from JWT token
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
     * Require guest authentication (for protected endpoints)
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

    /**
     * Require verified guest (identity-linked device)
     */
    public static function requireVerifiedGuest() {
        $guest = self::getCurrentGuest();

        if (!$guest) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Unauthorized',
                'message' => 'Guest authentication required'
            ]);
            exit;
        }

        if (!$guest['email_verified']) {
            http_response_code(403);
            echo json_encode([
                'error' => 'Forbidden',
                'message' => 'Email verification required'
            ]);
            exit;
        }

        return $guest;
    }
}
