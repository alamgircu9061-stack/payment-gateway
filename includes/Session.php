<?php
/**
 * Session Management
 * Secure session handling with regeneration and validation
 */

declare(strict_types=1);

namespace PaymentGateway;

class Session
{
    /** @var array<string,mixed> flash values already read during this request */
    private static array $flashRead = [];

    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => SESSION_SAMESITE,
        ]);

        session_name(SESSION_NAME);
        session_start();
        self::$started = true;

        self::validateSession();
    }

    public static function regenerate(bool $deleteOld = true): void
    {
        if (!self::$started) {
            self::start();
        }
        session_regenerate_id($deleteOld);
    }

    public static function validateSession(): void
    {
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
            $_SESSION['_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            return;
        }

        if (time() - $_SESSION['_created'] > SESSION_LIFETIME) {
            self::destroy();
            return;
        }

        if (isset($_SESSION['_ip']) && $_SESSION['_ip'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
            self::destroy();
            return;
        }

        if (isset($_SESSION['_ua']) && $_SESSION['_ua'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            self::destroy();
            return;
        }
    }

    public static function set(string $key, mixed $value): void
    {
        if (!self::$started) {
            self::start();
        }
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$started) {
            self::start();
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        if (!self::$started) {
            self::start();
        }
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        if (!self::$started) {
            self::start();
        }
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        if (!self::$started) {
            self::start();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                SESSION_NAME,
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        self::$started = false;
    }

    public static function flash(string $key, mixed $value = null): mixed
    {
        if (!self::$started) {
            self::start();
        }

        $flashKey = '_flash_' . $key;

        if ($value !== null) {
            $_SESSION[$flashKey] = $value;
            unset(self::$flashRead[$key]);
            return null;
        }

        // A flash message is removed from the session after it is read, but templates
        // usually read it twice in one request (`if (flash('x')) ... h(flash('x'))`),
        // so the value is remembered for the rest of this request.
        if (array_key_exists($key, self::$flashRead)) {
            return self::$flashRead[$key];
        }

        $value = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);
        if ($value !== null) {
            self::$flashRead[$key] = $value;
        }
        return $value;
    }

    public static function getFlash(string $key): mixed
    {
        return self::flash($key);
    }

    public static function setFlash(string $key, mixed $value): void
    {
        self::flash($key, $value);
    }

    public static function id(): string
    {
        if (!self::$started) {
            self::start();
        }
        return session_id();
    }
}

class Auth
{
    public static function login(array $user, bool $remember = false): void
    {
        Session::regenerate();
        Session::set('user_id', (int)$user['id']);
        Session::set('user_uid', $user['customer_uid'] ?? $user['admin_uid'] ?? '');
        Session::set('user_name', $user['full_name'] ?? ($user['first_name'] . ' ' . $user['last_name']));
        Session::set('user_email', $user['email']);
        Session::set('user_role', $user['role'] ?? 'customer');
        Session::set('user_logged_in', true);
        Session::set('login_time', time());

        if ($remember) {
            $token = Security::generateSecureToken(64);
            $expiry = time() + (30 * 24 * 60 * 60);
            setcookie('remember_token', $token, $expiry, '/', '', SESSION_SECURE, SESSION_HTTPONLY);
            // Store token in database with user_id and expiry
        }
    }

    public static function logout(): void
    {
        Session::destroy();
        setcookie('remember_token', '', time() - 3600, '/', '', SESSION_SECURE, SESSION_HTTPONLY);
    }

    public static function check(): bool
    {
        return Session::get('user_logged_in') === true;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id' => Session::get('user_id'),
            'uid' => Session::get('user_uid'),
            'name' => Session::get('user_name'),
            'email' => Session::get('user_email'),
            'role' => Session::get('user_role'),
        ];
    }

    public static function id(): ?int
    {
        return self::check() ? (int)Session::get('user_id') : null;
    }

    public static function role(): ?string
    {
        return self::check() ? Session::get('user_role') : null;
    }

    public static function isAdmin(): bool
    {
        $role = self::role();
        return in_array($role, ['super_admin', 'admin', 'manager'], true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'super_admin';
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            header('Location: ' . APP_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireAuth();
        if (!self::isAdmin()) {
            http_response_code(403);
            exit('Access denied: Admin privileges required');
        }
    }

    public static function requireSuperAdmin(): void
    {
        self::requireAuth();
        if (!self::isSuperAdmin()) {
            http_response_code(403);
            exit('Access denied: Super admin privileges required');
        }
    }
}