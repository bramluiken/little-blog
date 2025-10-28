<?php

/**
 * BlurtController
 *
 * Handles HTTP requests for blurt operations
 */
class BlurtController {
    private $blurtModel;
    private $auth;
    private $template;

    public function __construct() {
        $this->blurtModel = new Blurt();
        $this->auth = null;
        $this->template = new Template();
    }

    /**
     * Show the main feed of blurts
     */
    public function index($params) {
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $perPage = 20;

        $blurts = $this->blurtModel->getAll($page, $perPage);
        $totalBlurts = $this->blurtModel->getTotalCount();
        $totalPages = ceil($totalBlurts / $perPage);

        // Get reply counts and replies for each blurt
        $replyModel = new Reply();
        foreach ($blurts as &$blurt) {
            $blurt['reply_count'] = $replyModel->countByBlurtId($blurt['id']);
            $blurt['replies'] = $replyModel->getByBlurtId($blurt['id']);
        }

        // Check if current user is a guest
        $guest = GuestController::getCurrentGuest();

        $this->template
            ->setLayout('main')
            ->with([
                'blurts' => $blurts,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'isLoggedIn' => $thisAdminAuth::isAdmin(),
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                'guest' => $guest,
                'guestToken' => $_GET['guest_token'] ?? ''
            ]);

        echo $this->template->render('blurts/feed');
    }

    /**
     * Show a single blurt
     */
    public function show($params) {
        $id = $params['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo "Invalid blurt ID";
            return;
        }

        $blurt = $this->blurtModel->getById($id);

        if (!$blurt) {
            http_response_code(404);
            echo "Blurt not found";
            return;
        }

        // Get replies for this blurt
        $replyModel = new Reply();
        $replies = $replyModel->getByBlurtId($id);
        $replyCount = $replyModel->countByBlurtId($id);

        // Check if current user is a guest
        $guest = GuestController::getCurrentGuest();

        $this->template
            ->setLayout('main')
            ->with([
                'blurt' => $blurt,
                'replies' => $replies,
                'replyCount' => $replyCount,
                'isLoggedIn' => $thisAdminAuth::isAdmin(),
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                'isOwner' => $thisAdminAuth::isAdmin() &&
                            $this->blurtModel->isOwner($id, $this->auth->getUserId()),
                'guest' => $guest,
                'guestToken' => $_GET['guest_token'] ?? ''
            ]);

        echo $this->template->render('blurts/single');
    }

    /**
     * Show the create blurt form
     */
    public function create($params) {
        $thisAdminAuth::requireAdminAuth();

        $this->template
            ->setLayout('main')
            ->with([
                'isLoggedIn' => true,
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                'csrfToken' => $this->auth->generateCsrfToken()
            ]);

        echo $this->template->render('blurts/create');
    }

    /**
     * Store a new blurt
     */
    public function store($params) {
        $thisAdminAuth::requireAdminAuth();

        // Verify CSRF token
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            echo "Invalid CSRF token";
            return;
        }

        $content = $_POST['content'] ?? '';

        try {
            $blurtId = $this->blurtModel->create($this->auth->getUserId(), $content);
            Router::redirect('/blurts/' . $blurtId);
        } catch (Exception $e) {
            $this->template
                ->setLayout('main')
                ->with([
                    'error' => $e->getMessage(),
                    'content' => $content,
                    'isLoggedIn' => true,
                    'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                    'csrfToken' => $this->auth->generateCsrfToken()
                ]);

            echo $this->template->render('blurts/create');
        }
    }

    /**
     * Show edit form
     */
    public function edit($params) {
        $thisAdminAuth::requireAdminAuth();

        $id = $params['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo "Invalid blurt ID";
            return;
        }

        // Check ownership
        if (!$this->blurtModel->isOwner($id, $this->auth->getUserId())) {
            http_response_code(403);
            echo "You don't have permission to edit this blurt";
            return;
        }

        $blurt = $this->blurtModel->getById($id);

        if (!$blurt) {
            http_response_code(404);
            echo "Blurt not found";
            return;
        }

        $this->template
            ->setLayout('main')
            ->with([
                'blurt' => $blurt,
                'isLoggedIn' => true,
                'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                'csrfToken' => $this->auth->generateCsrfToken()
            ]);

        echo $this->template->render('blurts/edit');
    }

    /**
     * Update a blurt
     */
    public function update($params) {
        $thisAdminAuth::requireAdminAuth();

        $id = $params['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo "Invalid blurt ID";
            return;
        }

        // Verify CSRF token
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            echo "Invalid CSRF token";
            return;
        }

        // Check ownership
        if (!$this->blurtModel->isOwner($id, $this->auth->getUserId())) {
            http_response_code(403);
            echo "You don't have permission to edit this blurt";
            return;
        }

        $content = $_POST['content'] ?? '';

        try {
            $this->blurtModel->update($id, $content);
            Router::redirect('/blurts/' . $id);
        } catch (Exception $e) {
            $blurt = $this->blurtModel->getById($id);

            $this->template
                ->setLayout('main')
                ->with([
                    'error' => $e->getMessage(),
                    'blurt' => $blurt,
                    'isLoggedIn' => true,
                    'username' => $thisAdminAuth::getAdminIdentity()["canonical_name"] ?? "",
                    'csrfToken' => $this->auth->generateCsrfToken()
                ]);

            echo $this->template->render('blurts/edit');
        }
    }

    /**
     * Delete a blurt
     */
    public function destroy($params) {
        $thisAdminAuth::requireAdminAuth();

        $id = $params['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo "Invalid blurt ID";
            return;
        }

        // Verify CSRF token
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            echo "Invalid CSRF token";
            return;
        }

        // Check ownership
        if (!$this->blurtModel->isOwner($id, $this->auth->getUserId())) {
            http_response_code(403);
            echo "You don't have permission to delete this blurt";
            return;
        }

        $this->blurtModel->delete($id);
        Router::redirect('/');
    }
}
