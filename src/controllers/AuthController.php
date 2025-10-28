<?php

/**
 * AuthController
 *
 * Handles admin authentication using device-based email verification
 * Replaces old password-based authentication
 */
class AuthController {
    private $guestModel;
    private $identityModel;
    private $template;
    private $email;

    public function __construct() {
        $this->guestModel = new Guest();
        $this->identityModel = new Identity();
        $this->template = new Template();
        $this->email = new Email();
    }

    /**
     * Show admin email authentication form
     */
    public function showAdminAuth($params) {
        // Redirect if already authenticated as admin
        if (AdminAuth::isAdmin()) {
            Router::redirect('/');
        }

        $installed = $_GET['installed'] ?? false;
        $error = $_GET['error'] ?? null;

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => false,
                'pageTitle' => 'Admin Login',
                'installed' => $installed,
                'error' => $error
            ]);

        echo $this->template->render('admin/auth');
    }

    /**
     * Handle admin email authentication
     */
    public function authenticateAdmin($params) {
        $email = $_POST['email'] ?? '';

        if (empty($email)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Email is required'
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
            // Check if admin identity exists with this email
            $identity = $this->identityModel->getByEmail($email);

            if (!$identity || !$identity['is_admin']) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Admin account not found with this email'
                ]);
                return;
            }

            // Check if device already exists for this admin email
            $existingDevices = $this->guestModel->getDevicesByEmail($email);
            $hasVerifiedDevice = false;
            $verificationToken = null;

            foreach ($existingDevices as $device) {
                if ($device['email_verified'] && $device['identity_id'] == $identity['id']) {
                    $hasVerifiedDevice = true;
                    break;
                }
                if ($device['verification_token']) {
                    $verificationToken = $device['verification_token'];
                }
            }

            // Generate device token
            $deviceId = bin2hex(random_bytes(16));
            $token = JWT::encode([
                'email' => $email,
                'name' => $identity['canonical_name'],
                'type' => 'admin',
                'device_id' => $deviceId,
                'issued_at' => time()
            ]);

            $tokenHash = JWT::hash($token);

            if ($hasVerifiedDevice || !empty($verificationToken)) {
                // Admin has verified devices - new device must verify
                // Use existing verification token or identity's token
                if (!$verificationToken) {
                    $verificationToken = $identity['verification_token'] ?? bin2hex(random_bytes(32));

                    // Update identity with verification token if not set
                    if (!$identity['verification_token']) {
                        $this->guestModel->getDatabase()->execute(
                            "UPDATE identities SET verification_token = :token WHERE id = :id",
                            [':token' => $verificationToken, ':id' => $identity['id']]
                        );
                    }
                }

                // Create unverified device session
                $this->createAdminDeviceSession($tokenHash, null, $identity['canonical_name'], $email, false, $verificationToken);

                // Send verification email
                $adminData = [
                    'id' => $identity['id'],
                    'name' => $identity['canonical_name'],
                    'email' => $email,
                    'token' => $token,
                    'verification_token' => $verificationToken
                ];

                $this->email->sendAdminVerification($adminData, $verificationToken);

                echo json_encode([
                    'success' => true,
                    'device_token' => $token,
                    'email_verified' => false,
                    'requires_verification' => true,
                    'message' => 'Admin verification required. Check your email to verify this device.'
                ]);
            } else {
                // First admin device - still requires verification for security
                $verificationToken = bin2hex(random_bytes(32));

                // Create unverified device session
                $this->createAdminDeviceSession($tokenHash, null, $identity['canonical_name'], $email, false, $verificationToken);

                // Send verification email
                $adminData = [
                    'id' => $identity['id'],
                    'name' => $identity['canonical_name'],
                    'email' => $email,
                    'token' => $token,
                    'verification_token' => $verificationToken
                ];

                $this->email->sendAdminVerification($adminData, $verificationToken);

                echo json_encode([
                    'success' => true,
                    'device_token' => $token,
                    'email_verified' => false,
                    'requires_verification' => true,
                    'message' => 'Admin verification required. Check your email to verify this device.'
                ]);
            }
        } catch (Exception $e) {
            error_log('Admin auth error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }

    /**
     * Create admin device session
     */
    private function createAdminDeviceSession($tokenHash, $identityId, $name, $email, $verified, $verificationToken) {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $db = Database::getInstance();

        $db->execute(
            "INSERT INTO device_sessions
             (device_token_hash, identity_id, device_fingerprint, ip_address, name, email, email_verified, verification_token)
             VALUES (:device_token_hash, :identity_id, :device_fingerprint, :ip_address, :name, :email, :email_verified, :verification_token)",
            [
                ':device_token_hash' => $tokenHash,
                ':identity_id' => $identityId,
                ':device_fingerprint' => $userAgent,
                ':ip_address' => $ipAddress,
                ':name' => $name,
                ':email' => $email,
                ':email_verified' => $verified,
                ':verification_token' => $verificationToken
            ]
        );
    }

    /**
     * Handle admin email verification
     */
    public function verifyAdmin($params) {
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
            echo $this->template->render('admin/verified');
            return;
        }

        // Verify admin email and link device(s) to identity
        $success = $this->guestModel->verifyEmailAndLinkDevice($verificationToken, $deviceToken);

        if ($success) {
            $message = $deviceToken
                ? 'Admin device verified successfully! You can now access admin features.'
                : 'Admin email verified successfully! You can now use this verification link on other devices.';
        } else {
            $message = 'Invalid or expired verification token';
        }

        $this->template
            ->setLayout('main')
            ->with([
                'success' => $success ? $message : null,
                'error' => !$success ? $message : null,
                'isLoggedIn' => false,
                'isAdmin' => $success,
                'device_token' => $deviceToken
            ]);

        echo $this->template->render('admin/verified');
    }

    /**
     * Logout (clear device token)
     */
    public function logout($params) {
        // For device-based auth, logout is handled client-side (clear localStorage)
        // But we can provide a page that instructs the client to clear the token

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => false,
                'pageTitle' => 'Logged Out'
            ]);

        echo $this->template->render('auth/logout');
    }
}
