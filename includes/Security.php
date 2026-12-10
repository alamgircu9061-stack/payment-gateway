<?php
/**
 * Security Utilities
 * CSRF protection, input sanitization, encryption, rate limiting
 */

declare(strict_types=1);

namespace PaymentGateway;

use RuntimeException;

class Security
{
    private static array $csrfTokens = [];

    public static function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION[CSRF_TOKEN_NAME] = $token;
        $_SESSION[CSRF_TOKEN_NAME . '_time'] = time();
        return $token;
    }

    public static function validateCsrfToken(string $token): bool
    {
        if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($_SESSION[CSRF_TOKEN_NAME . '_time'])) {
            return false;
        }

        if (time() - $_SESSION[CSRF_TOKEN_NAME . '_time'] > CSRF_TOKEN_LIFETIME) {
            self::clearCsrfToken();
            return false;
        }

        $valid = hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
        if ($valid) {
            self::clearCsrfToken();
        }
        return $valid;
    }

    public static function clearCsrfToken(): void
    {
        unset($_SESSION[CSRF_TOKEN_NAME], $_SESSION[CSRF_TOKEN_NAME . '_time']);
    }

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            return self::generateCsrfToken();
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    public static function csrfField(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            CSRF_TOKEN_NAME,
            htmlspecialchars(self::getCsrfToken(), ENT_QUOTES, 'UTF-8')
        );
    }

    public static function sanitizeInput(string $input, int $flags = ENT_QUOTES): string
    {
        return htmlspecialchars(trim($input), $flags, 'UTF-8');
    }

    public static function sanitizeArray(array $data): array
    {
        return array_map([self::class, 'sanitizeInput'], $data);
    }

    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validatePhone(string $phone): bool
    {
        return preg_match('/^[\+]?[0-9\s\-\(\)]{10,20}$/', $phone) === 1;
    }

    public static function validateAmount(string $amount): bool
    {
        return preg_match('/^\d+(\.\d{1,2})?$/', $amount) === 1 && (float)$amount > 0;
    }

    public static function validateCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), ['BDT', 'USD', 'EUR', 'GBP'], true);
    }

    public static function generateIdempotencyKey(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function generateTransactionId(string $prefix = TRANSACTION_PREFIX): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            date('YmdHis'),
            strtoupper(substr(bin2hex(random_bytes(4)), 0, 8))
        );
    }

    public static function generateOrderId(string $prefix = ORDER_PREFIX): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            date('YmdHis'),
            strtoupper(substr(bin2hex(random_bytes(4)), 0, 8))
        );
    }

    public static function generateRefundId(string $prefix = REFUND_PREFIX): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            date('YmdHis'),
            strtoupper(substr(bin2hex(random_bytes(4)), 0, 8))
        );
    }

    public static function generateReceiptNumber(string $prefix = RECEIPT_PREFIX): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            date('Ymd'),
            strtoupper(substr(bin2hex(random_bytes(4)), 0, 8))
        );
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ALGO, PASSWORD_OPTIONS);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ALGO, PASSWORD_OPTIONS);
    }

    public static function generateSecureToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    public static function constantTimeCompare(string $a, string $b): bool
    {
        return hash_equals($a, $b);
    }

    public static function encrypt(string $data, string $key): string
    {
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt($data, 'AES-256-GCM', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encryptedData, string $key): string
    {
        $data = base64_decode($encryptedData, true);
        if ($data === false || strlen($data) < 33) {
            throw new RuntimeException('Invalid encrypted data');
        }
        $iv = substr($data, 0, 16);
        $tag = substr($data, 16, 16);
        $ciphertext = substr($data, 32);
        $plaintext = openssl_decrypt($ciphertext, 'AES-256-GCM', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed');
        }
        return $plaintext;
    }

    public static function maskCardNumber(string $cardNumber): string
    {
        $clean = preg_replace('/\D/', '', $cardNumber);
        if (strlen($clean) < 4) {
            return str_repeat('*', strlen($clean));
        }
        return str_repeat('*', strlen($clean) - 4) . substr($clean, -4);
    }

    public static function maskPhone(string $phone): string
    {
        $clean = preg_replace('/\D/', '', $phone);
        if (strlen($clean) < 4) {
            return str_repeat('*', strlen($clean));
        }
        return substr($clean, 0, 3) . str_repeat('*', strlen($clean) - 7) . substr($clean, -4);
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $domain = $parts[1];
        if (strlen($local) <= 2) {
            return str_repeat('*', strlen($local)) . '@' . $domain;
        }
        return substr($local, 0, 1) . str_repeat('*', strlen($local) - 2) . substr($local, -1) . '@' . $domain;
    }

    public static function verifySignature(string $payload, string $signature, string $secret): bool
    {
        $expected = hash_hmac('sha256', $payload, $secret);
        return self::constantTimeCompare($expected, $signature);
    }

    public static function generateSignature(string $payload, string $secret): string
    {
        return hash_hmac('sha256', $payload, $secret);
    }
}

class RateLimiter
{
    private static array $limits = [];

    public static function check(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $now = time();
        $cacheKey = "ratelimit:{$key}";

        if (!isset(self::$limits[$cacheKey])) {
            self::$limits[$cacheKey] = [];
        }

        self::$limits[$cacheKey] = array_filter(
            self::$limits[$cacheKey],
            fn($time) => $now - $time < $windowSeconds
        );

        if (count(self::$limits[$cacheKey]) >= $maxAttempts) {
            return false;
        }

        self::$limits[$cacheKey][] = $now;
        return true;
    }

    public static function getRemaining(string $key, int $maxAttempts, int $windowSeconds): int
    {
        $now = time();
        $cacheKey = "ratelimit:{$key}";

        if (!isset(self::$limits[$cacheKey])) {
            return $maxAttempts;
        }

        $attempts = array_filter(
            self::$limits[$cacheKey],
            fn($time) => $now - $time < $windowSeconds
        );

        return max(0, $maxAttempts - count($attempts));
    }

    public static function getResetTime(string $key, int $windowSeconds): int
    {
        $cacheKey = "ratelimit:{$key}";

        if (!isset(self::$limits[$cacheKey]) || empty(self::$limits[$cacheKey])) {
            return time() + $windowSeconds;
        }

        return min(self::$limits[$cacheKey]) + $windowSeconds;
    }

    public static function clear(string $key): void
    {
        $cacheKey = "ratelimit:{$key}";
        unset(self::$limits[$cacheKey]);
    }
}

