<?php

/**
 * Language Controller
 *
 * Handles language switching and preference storage
 */
class LanguageController {

    /**
     * Set user language preference
     */
    public function setLanguage() {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        $locale = $_POST['locale'] ?? '';

        // Validate locale
        if (!in_array($locale, AVAILABLE_LOCALES)) {
            echo json_encode(['success' => false, 'message' => 'Invalid locale']);
            return;
        }

        // Store in session
        if (!isset($_SESSION)) {
            session_start();
        }
        $_SESSION['locale'] = $locale;

        // If user is logged in, update database
        if (isset($_SESSION['user_id'])) {
            try {
                $db = Database::getInstance();
                $db->execute(
                    "UPDATE users SET language = :language WHERE id = :id",
                    ['language' => $locale, 'id' => $_SESSION['user_id']]
                );
            } catch (Exception $e) {
                error_log("Failed to update user language: " . $e->getMessage());
            }
        }

        // If guest is logged in, update guest language
        if (isset($_SESSION['guest_id'])) {
            try {
                $db = Database::getInstance();
                $db->execute(
                    "UPDATE guests SET language = :language WHERE id = :id",
                    ['language' => $locale, 'id' => $_SESSION['guest_id']]
                );
            } catch (Exception $e) {
                error_log("Failed to update guest language: " . $e->getMessage());
            }
        }

        echo json_encode(['success' => true, 'locale' => $locale]);
    }
}
