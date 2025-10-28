<?php

/**
 * JWT Class
 *
 * Simple JWT implementation for guest authentication
 * Based on HS256 (HMAC with SHA-256)
 */
class JWT {
    private static $secret;

    /**
     * Initialize with secret key
     */
    public static function init() {
        self::$secret = getenv('JWT_SECRET') ?: 'your-secret-key-change-this-in-production';
    }

    /**
     * Encode data to JWT
     * Note: Tokens never expire for device sessions
     */
    public static function encode($payload, $expiresIn = null) {
        self::init();

        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        $payload['iat'] = time();
        // Device sessions never expire - omit exp claim
        // if ($expiresIn) {
        //     $payload['exp'] = time() + $expiresIn;
        // }

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac(
            'sha256',
            "$headerEncoded.$payloadEncoded",
            self::$secret,
            true
        );
        $signatureEncoded = self::base64UrlEncode($signature);

        return "$headerEncoded.$payloadEncoded.$signatureEncoded";
    }

    /**
     * Decode and verify JWT
     */
    public static function decode($token) {
        self::init();

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        // Verify signature
        $signature = hash_hmac(
            'sha256',
            "$headerEncoded.$payloadEncoded",
            self::$secret,
            true
        );
        $signatureCheck = self::base64UrlEncode($signature);

        if ($signatureCheck !== $signatureEncoded) {
            throw new Exception('Invalid signature');
        }

        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        // Device sessions never expire - skip expiration check
        // if (isset($payload['exp']) && $payload['exp'] < time()) {
        //     throw new Exception('Token expired');
        // }

        return $payload;
    }

    /**
     * Verify token and return payload, or null if invalid
     */
    public static function verify($token) {
        try {
            return self::decode($token);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Generate hash of token for database storage
     */
    public static function hash($token) {
        return hash('sha256', $token);
    }
}
