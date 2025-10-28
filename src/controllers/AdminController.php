<?php

/**
 * AdminController
 *
 * Handles admin management: creating new admins, listing admins, managing devices
 */
class AdminController {
    private $identityModel;
    private $guestModel;
    private $template;
    private $email;

    public function __construct() {
        $this->identityModel = new Identity();
        $this->guestModel = new Guest();
        $this->template = new Template();
        $this->email = new Email();
    }

    /**
     * Show admin management dashboard
     */
    public function showManagement($params) {
        $admin = AdminAuth::requireAdminAuth();

        $admins = $this->identityModel->getAllAdmins();
        $guests = $this->identityModel->getAllGuests();

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => true,
                'isAdmin' => true,
                'pageTitle' => 'Admin Management',
                'admins' => $admins,
                'guests' => $guests,
                'currentAdmin' => $admin
            ]);

        echo $this->template->render('admin/manage');
    }

    /**
     * Show create admin form
     */
    public function showCreateAdmin($params) {
        $admin = AdminAuth::requireAdminAuth();

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => true,
                'isAdmin' => true,
                'pageTitle' => 'Create New Admin',
                'currentAdmin' => $admin
            ]);

        echo $this->template->render('admin/create');
    }

    /**
     * Create a new admin
     */
    public function createAdmin($params) {
        $admin = AdminAuth::requireAdminApiAuth();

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
            // Check if email already exists
            $existing = $this->identityModel->getByEmail($email);
            if ($existing) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Email already exists'
                ]);
                return;
            }

            // Create admin identity (unverified initially)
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

            echo json_encode([
                'success' => true,
                'message' => 'Admin invitation sent! They must verify their email to access admin features.',
                'admin_id' => $identityId
            ]);
        } catch (Exception $e) {
            error_log('Create admin error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }

    /**
     * List all admins
     */
    public function listAdmins($params) {
        $admin = AdminAuth::requireAdminApiAuth();

        $page = $_GET['page'] ?? 1;
        $admins = $this->identityModel->getAllAdmins($page);

        echo json_encode([
            'success' => true,
            'admins' => $admins,
            'total' => $this->identityModel->getAdminCount()
        ]);
    }

    /**
     * Revoke admin privileges
     */
    public function revokeAdmin($params) {
        $currentAdmin = AdminAuth::requireAdminApiAuth();

        $identityId = $params['id'] ?? null;

        if (!$identityId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Identity ID required'
            ]);
            return;
        }

        // Prevent revoking own admin status
        if ($identityId == $currentAdmin['identity_id']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Cannot revoke your own admin privileges'
            ]);
            return;
        }

        try {
            $this->identityModel->demoteFromAdmin($identityId);

            echo json_encode([
                'success' => true,
                'message' => 'Admin privileges revoked successfully'
            ]);
        } catch (Exception $e) {
            error_log('Revoke admin error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }

    /**
     * Delete admin identity completely
     */
    public function deleteAdmin($params) {
        $currentAdmin = AdminAuth::requireAdminApiAuth();

        $identityId = $params['id'] ?? null;

        if (!$identityId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Identity ID required'
            ]);
            return;
        }

        // Prevent deleting own account
        if ($identityId == $currentAdmin['identity_id']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Cannot delete your own admin account'
            ]);
            return;
        }

        // Check if this is the last admin
        if ($this->identityModel->getAdminCount() <= 1) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Cannot delete the last admin'
            ]);
            return;
        }

        try {
            $this->identityModel->delete($identityId);

            echo json_encode([
                'success' => true,
                'message' => 'Admin deleted successfully'
            ]);
        } catch (Exception $e) {
            error_log('Delete admin error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }

    /**
     * Show admin device management
     */
    public function showDevices($params) {
        $admin = AdminAuth::requireAdminAuth();

        $devices = $this->identityModel->getDevices($admin['identity_id']);

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => true,
                'isAdmin' => true,
                'pageTitle' => 'My Devices',
                'devices' => $devices,
                'currentDeviceId' => $admin['id'],
                'currentAdmin' => $admin
            ]);

        echo $this->template->render('admin/devices');
    }

    /**
     * Revoke a specific device
     */
    public function revokeDevice($params) {
        $admin = AdminAuth::requireAdminApiAuth();

        $deviceId = $params['id'] ?? null;

        if (!$deviceId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Device ID required'
            ]);
            return;
        }

        // Get device to verify ownership
        $device = $this->guestModel->getDeviceById($deviceId);

        if (!$device || $device['identity_id'] != $admin['identity_id']) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'You can only revoke your own devices'
            ]);
            return;
        }

        // Prevent revoking current device
        if ($deviceId == $admin['id']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Cannot revoke current device'
            ]);
            return;
        }

        try {
            $tokenHash = $device['device_token_hash'];
            $this->guestModel->revokeDevice($tokenHash);

            echo json_encode([
                'success' => true,
                'message' => 'Device revoked successfully'
            ]);
        } catch (Exception $e) {
            error_log('Revoke device error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }
}
