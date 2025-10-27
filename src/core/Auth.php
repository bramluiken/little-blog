<?php

/**
 * Auth Class
 *
 * Handles user authentication and session management
 */
class Auth {
    private $db;
    private static $instance = null;

    private function __construct() {
        $this->db = Database::getInstance();
        $this->startSession();
    }

    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Start session if not already started
     */
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Attempt to log in a user
     */
    public function login($username, $password) {
        $user = $this->db->queryOne(
            "SELECT * FROM users WHERE username = :username",
            [':username' => $username]
        );

        if (!$user) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Set session data
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['logged_in'] = true;

        return true;
    }

    /**
     * Log out the current user
     */
    public function logout() {
        $_SESSION = [];

        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        session_destroy();
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get current username
     */
    public function getUsername() {
        return $_SESSION['username'] ?? null;
    }

    /**
     * Get current user data
     */
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $userId = $this->getUserId();
        return $this->db->queryOne(
            "SELECT id, username, email, created_at FROM users WHERE id = :id",
            [':id' => $userId]
        );
    }

    /**
     * Require authentication (redirect to login if not authenticated)
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            Router::redirect('/login');
        }
    }

    /**
     * Check if authenticated for API requests (returns JSON error)
     */
    public function requireApiAuth() {
        if (!$this->isLoggedIn()) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Unauthorized',
                'message' => 'Authentication required'
            ]);
            exit;
        }
    }

    /**
     * Change user password
     */
    public function changePassword($userId, $newPassword) {
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);

        return $this->db->execute(
            "UPDATE users SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id",
            [':hash' => $passwordHash, ':id' => $userId]
        );
    }

    /**
     * Create a new user (for setup/admin purposes)
     */
    public function createUser($username, $password, $email = null) {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        try {
            $this->db->execute(
                "INSERT INTO users (username, password_hash, email) VALUES (:username, :hash, :email)",
                [':username' => $username, ':hash' => $passwordHash, ':email' => $email]
            );
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Failed to create user: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify if a username exists
     */
    public function userExists($username) {
        $user = $this->db->queryOne(
            "SELECT id FROM users WHERE username = :username",
            [':username' => $username]
        );
        return $user !== false;
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
