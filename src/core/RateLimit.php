<?php

/**
 * Rate Limiter
 *
 * Simple file-based rate limiting to prevent abuse
 */
class RateLimit {
    private $storageDir;

    public function __construct() {
        $this->storageDir = BASE_PATH . '/storage/ratelimit';

        // Create storage directory if it doesn't exist
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }

    /**
     * Check if action is allowed for identifier
     *
     * @param string $action Action type (e.g., 'email_check', 'reply_submit')
     * @param string $identifier Usually IP address
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $windowSeconds Time window in seconds
     * @return bool True if allowed, false if rate limited
     */
    public function check($action, $identifier, $maxAttempts = 10, $windowSeconds = 3600) {
        $key = $this->getKey($action, $identifier);
        $file = $this->storageDir . '/' . $key . '.json';

        // Clean old files periodically (1% chance)
        if (rand(1, 100) === 1) {
            $this->cleanup();
        }

        $now = time();
        $attempts = [];

        // Read existing attempts
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['attempts'])) {
                $attempts = $data['attempts'];
            }
        }

        // Remove attempts outside the time window
        $attempts = array_filter($attempts, function($timestamp) use ($now, $windowSeconds) {
            return ($now - $timestamp) < $windowSeconds;
        });

        // Check if limit exceeded
        if (count($attempts) >= $maxAttempts) {
            return false;
        }

        // Record this attempt
        $attempts[] = $now;
        file_put_contents($file, json_encode(['attempts' => $attempts]));

        return true;
    }

    /**
     * Get remaining attempts
     */
    public function getRemaining($action, $identifier, $maxAttempts = 10, $windowSeconds = 3600) {
        $key = $this->getKey($action, $identifier);
        $file = $this->storageDir . '/' . $key . '.json';

        if (!file_exists($file)) {
            return $maxAttempts;
        }

        $now = time();
        $data = json_decode(file_get_contents($file), true);
        $attempts = $data['attempts'] ?? [];

        // Count attempts within window
        $recentAttempts = array_filter($attempts, function($timestamp) use ($now, $windowSeconds) {
            return ($now - $timestamp) < $windowSeconds;
        });

        return max(0, $maxAttempts - count($recentAttempts));
    }

    /**
     * Get time until rate limit resets
     */
    public function getResetTime($action, $identifier, $windowSeconds = 3600) {
        $key = $this->getKey($action, $identifier);
        $file = $this->storageDir . '/' . $key . '.json';

        if (!file_exists($file)) {
            return 0;
        }

        $data = json_decode(file_get_contents($file), true);
        $attempts = $data['attempts'] ?? [];

        if (empty($attempts)) {
            return 0;
        }

        $oldestAttempt = min($attempts);
        $resetTime = $oldestAttempt + $windowSeconds;

        return max(0, $resetTime - time());
    }

    /**
     * Clear rate limit for identifier
     */
    public function clear($action, $identifier) {
        $key = $this->getKey($action, $identifier);
        $file = $this->storageDir . '/' . $key . '.json';

        if (file_exists($file)) {
            unlink($file);
        }
    }

    /**
     * Generate storage key
     */
    private function getKey($action, $identifier) {
        return md5($action . ':' . $identifier);
    }

    /**
     * Clean up old rate limit files
     */
    private function cleanup() {
        $files = glob($this->storageDir . '/*.json');
        $now = time();
        $maxAge = 86400; // 24 hours

        foreach ($files as $file) {
            if (($now - filemtime($file)) > $maxAge) {
                unlink($file);
            }
        }
    }

    /**
     * Get client IP address
     */
    public static function getClientIp() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Check for proxy headers
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            $ip = $_SERVER['HTTP_X_REAL_IP'];
        }

        return $ip;
    }
}
