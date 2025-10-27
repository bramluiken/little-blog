<?php

/**
 * AuthController
 *
 * Handles authentication-related HTTP requests
 */
class AuthController {
    private $auth;
    private $template;

    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->template = new Template();
    }

    /**
     * Show login form
     */
    public function showLogin($params) {
        // Redirect if already logged in
        if ($this->auth->isLoggedIn()) {
            Router::redirect('/');
        }

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => false,
                'csrfToken' => $this->auth->generateCsrfToken()
            ]);

        echo $this->template->render('auth/login');
    }

    /**
     * Process login
     */
    public function login($params) {
        // Verify CSRF token
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            echo "Invalid CSRF token";
            return;
        }

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if ($this->auth->login($username, $password)) {
            Router::redirect('/');
        } else {
            $this->template
                ->setLayout('main')
                ->with([
                    'error' => 'Invalid username or password',
                    'isLoggedIn' => false,
                    'csrfToken' => $this->auth->generateCsrfToken()
                ]);

            echo $this->template->render('auth/login');
        }
    }

    /**
     * Logout
     */
    public function logout($params) {
        $this->auth->logout();
        Router::redirect('/');
    }
}
