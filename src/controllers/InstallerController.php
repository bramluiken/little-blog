<?php

/**
 * InstallerController
 *
 * Handles first-time installation and setup
 * Creates the first admin account
 */
class InstallerController {
    private $identityModel;
    private $template;
    private $email;

    public function __construct() {
        $this->identityModel = new Identity();
        $this->template = new Template();
        $this->email = new Email();
    }

    /**
     * Check if installer should run
     */
    private function canInstall() {
        // Check if .installed file exists
        $installedFile = __DIR__ . '/../../.installed';
        if (file_exists($installedFile)) {
            return false;
        }

        // Check if any admin exists
        if ($this->identityModel->hasAnyAdmin()) {
            // Create .installed file to prevent future runs
            file_put_contents($installedFile, date('Y-m-d H:i:s'));
            return false;
        }

        return true;
    }

    /**
     * Show installer form
     */
    public function showInstaller($params) {
        if (!$this->canInstall()) {
            Router::redirect('/admin/auth?error=' . urlencode('System already installed'));
            return;
        }

        $this->template
            ->setLayout('minimal')
            ->with([
                'isLoggedIn' => false,
                'pageTitle' => 'Install Little Blog'
            ]);

        echo $this->template->render('installer/setup');
    }

    /**
     * Process installation
     */
    public function install($params) {
        if (!$this->canInstall()) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'System already installed'
            ]);
            return;
        }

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
            // Create first admin identity (unverified)
            $verificationToken = bin2hex(random_bytes(32));
            $identityId = $this->identityModel->createAdmin($email, $name, $verificationToken);

            // Send verification email
            $adminData = [
                'id' => $identityId,
                'name' => $name,
                'email' => $email,
                'verification_token' => $verificationToken
            ];

            $this->email->sendNewAdminInvite($adminData, $verificationToken);

            // Create .installed file
            $installedFile = __DIR__ . '/../../.installed';
            file_put_contents($installedFile, date('Y-m-d H:i:s') . "\nAdmin: $email");

            echo json_encode([
                'success' => true,
                'message' => 'Installation complete! Check your email to verify your admin account and log in.',
                'redirect' => '/admin/auth?installed=true'
            ]);
        } catch (Exception $e) {
            error_log('Installation error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Installation failed. Please check your database connection and try again.'
            ]);
        }
    }

    /**
     * Check installation status (API endpoint)
     */
    public function checkStatus($params) {
        $installed = !$this->canInstall();

        echo json_encode([
            'installed' => $installed,
            'has_admin' => $this->identityModel->hasAnyAdmin()
        ]);
    }
}
