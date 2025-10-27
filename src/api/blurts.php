<?php

/**
 * REST API for Blurts
 *
 * Handles JSON API requests for blurt operations
 */

// Set JSON content type
header('Content-Type: application/json');

// Include required files
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Blurt.php';

// Initialize dependencies
$blurtModel = new Blurt();
$auth = Auth::getInstance();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Parse the request URI to get the blurt ID if present
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uriParts = explode('/', trim($uri, '/'));

// Check if there's a blurt ID in the URL
$blurtId = null;
if (count($uriParts) >= 3 && $uriParts[1] === 'blurts') {
    $blurtId = intval($uriParts[2]);
}

/**
 * Send JSON response
 */
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

/**
 * Send error response
 */
function sendError($message, $statusCode = 400) {
    sendResponse([
        'error' => true,
        'message' => $message
    ], $statusCode);
}

/**
 * Get JSON input from request body
 */
function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true);
}

// Handle different HTTP methods
try {
    switch ($method) {
        case 'GET':
            if ($blurtId) {
                // Get a single blurt
                $blurt = $blurtModel->getById($blurtId);

                if (!$blurt) {
                    sendError('Blurt not found', 404);
                }

                sendResponse([
                    'success' => true,
                    'blurt' => $blurt
                ]);
            } else {
                // Get all blurts with pagination
                $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                $perPage = isset($_GET['per_page']) ? min(100, max(1, intval($_GET['per_page']))) : 20;

                $blurts = $blurtModel->getAll($page, $perPage);
                $totalCount = $blurtModel->getTotalCount();

                sendResponse([
                    'success' => true,
                    'blurts' => $blurts,
                    'pagination' => [
                        'page' => $page,
                        'per_page' => $perPage,
                        'total' => $totalCount,
                        'total_pages' => ceil($totalCount / $perPage)
                    ]
                ]);
            }
            break;

        case 'POST':
            // Create a new blurt (requires authentication)
            $auth->requireApiAuth();

            $input = getJsonInput();
            $content = $input['content'] ?? '';

            if (empty(trim($content))) {
                sendError('Content is required', 400);
            }

            $blurtId = $blurtModel->create($auth->getUserId(), $content);
            $blurt = $blurtModel->getById($blurtId);

            sendResponse([
                'success' => true,
                'message' => 'Blurt created successfully',
                'blurt' => $blurt
            ], 201);
            break;

        case 'PUT':
            // Update a blurt (requires authentication and ownership)
            $auth->requireApiAuth();

            if (!$blurtId) {
                sendError('Blurt ID is required', 400);
            }

            // Check ownership
            if (!$blurtModel->isOwner($blurtId, $auth->getUserId())) {
                sendError('You do not have permission to edit this blurt', 403);
            }

            $input = getJsonInput();
            $content = $input['content'] ?? '';

            if (empty(trim($content))) {
                sendError('Content is required', 400);
            }

            $blurtModel->update($blurtId, $content);
            $blurt = $blurtModel->getById($blurtId);

            sendResponse([
                'success' => true,
                'message' => 'Blurt updated successfully',
                'blurt' => $blurt
            ]);
            break;

        case 'DELETE':
            // Delete a blurt (requires authentication and ownership)
            $auth->requireApiAuth();

            if (!$blurtId) {
                sendError('Blurt ID is required', 400);
            }

            // Check ownership
            if (!$blurtModel->isOwner($blurtId, $auth->getUserId())) {
                sendError('You do not have permission to delete this blurt', 403);
            }

            $blurtModel->delete($blurtId);

            sendResponse([
                'success' => true,
                'message' => 'Blurt deleted successfully'
            ]);
            break;

        default:
            sendError('Method not allowed', 405);
            break;
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('An error occurred: ' . $e->getMessage(), 500);
}
