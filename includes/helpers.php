<?php
/**
 * Global Helper Functions
 */

declare(strict_types=1);

use PaymentGateway\Security;
use PaymentGateway\Session;
use PaymentGateway\Database;
use PaymentGateway\Auth;

function security_generate_csrf_token(): string
{
    return Security::generateCsrfToken();
}

function security_validate_csrf_token(string $token): bool
{
    return Security::validateCsrfToken($token);
}

function security_csrf_field(): string
{
    return Security::csrfField();
}

function security_sanitize_input(string $input): string
{
    return Security::sanitizeInput($input);
}

function security_validate_email(string $email): bool
{
    return Security::validateEmail($email);
}

function security_validate_phone(string $phone): bool
{
    return Security::validatePhone($phone);
}

function security_validate_amount(string $amount): bool
{
    return Security::validateAmount($amount);
}

function security_hash_password(string $password): string
{
    return Security::hashPassword($password);
}

function security_verify_password(string $password, string $hash): bool
{
    return Security::verifyPassword($password, $hash);
}

function security_generate_idempotency_key(): string
{
    return Security::generateIdempotencyKey();
}

function security_generate_transaction_id(string $prefix = TRANSACTION_PREFIX): string
{
    return Security::generateTransactionId($prefix);
}

function security_generate_order_id(string $prefix = ORDER_PREFIX): string
{
    return Security::generateOrderId($prefix);
}

function security_generate_refund_id(string $prefix = REFUND_PREFIX): string
{
    return Security::generateRefundId($prefix);
}

function security_generate_receipt_number(string $prefix = RECEIPT_PREFIX): string
{
    return Security::generateReceiptNumber($prefix);
}

function security_generate_secure_token(int $length = 32): string
{
    return Security::generateSecureToken($length);
}

function app(string $path = ''): string
{
    return APP_URL . ($path ? '/' . ltrim($path, '/') : '');
}

function asset(string $path): string
{
    return app('assets/' . ltrim($path, '/'));
}

function route(string $name, array $params = []): string
{
    $routes = [
        'home' => '/',
        'checkout' => '/checkout.php',
        'payment_callback' => '/api/payment/callback.php',
        'payment_webhook' => '/api/payment/webhook.php',
        'login' => '/login.php',
        'register' => '/register.php',
        'logout' => '/logout.php',
        'dashboard' => '/customer/dashboard.php',
        'new_payment' => '/customer/new_payment.php',
        'payment_history' => '/customer/history.php',
        'admin_dashboard' => '/admin/dashboard.php',
        'admin_transactions' => '/admin/transactions.php',
        'admin_orders' => '/admin/orders.php',
        'admin_customers' => '/admin/customers.php',
        'admin_gateways' => '/admin/gateways.php',
        'admin_settings' => '/admin/settings.php',
        'admin_refunds' => '/admin/refunds.php',
        'admin_transaction_detail' => '/admin/transaction_detail.php',
        'admin_order_detail' => '/admin/order_detail.php',
        'admin_customer_detail' => '/admin/customer_detail.php',
        'admin_refund_detail' => '/admin/refund_detail.php',
        'admin_transaction_logs' => '/admin/api/transaction_logs.php',
        'admin_refund_create' => '/admin/api/refund_create.php',
        'admin_refund_reject' => '/admin/api/refund_reject.php',
        'admin_refund_process' => '/admin/api/refund_process.php',
        'admin_order_update_status' => '/admin/api/order_update_status.php',
        'admin_customer_update_status' => '/admin/api/customer_update_status.php',
        'admin_clear_cache' => '/admin/api/clear_cache.php',
        'admin_clear_logs' => '/admin/api/clear_logs.php',
        'admin_reset_data' => '/admin/api/reset_data.php',
    ];

    $url = $routes[$name] ?? '/';
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return app($url);
}

/**
 * number_format() that accepts MySQL DECIMAL/COUNT values (returned as strings or null).
 * Needed because every file uses strict_types=1.
 */
function nf(mixed $number, int $decimals = 0, string $decimalSeparator = '.', string $thousandsSeparator = ','): string
{
    return number_format((float)$number, $decimals, $decimalSeparator, $thousandsSeparator);
}

function formatCurrency(mixed $amount, string $currency = CURRENCY): string
{
    return APP_CURRENCY_SYMBOL . ' ' . number_format((float)$amount, CURRENCY_DECIMALS, '.', ',');
}

function formatDate(string|DateTime|null $date, string $format = 'd M Y, h:i A'): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    $ts = strtotime($date);
    return $ts === false ? '-' : date($format, $ts);
}

function timeAgo(string|DateTime|null $date): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    $time = $date instanceof DateTime ? $date->getTimestamp() : (strtotime($date) ?: time());
    $diff = time() - $time;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return formatDate($date);
}

function statusBadge(?string $status): string
{
    $classes = [
        'initiated' => 'bg-secondary',
        'pending' => 'bg-warning text-dark',
        'processing' => 'bg-info',
        'success' => 'bg-success',
        'completed' => 'bg-success',
        'failed' => 'bg-danger',
        'cancelled' => 'bg-dark',
        'refunded' => 'bg-primary',
        'partially_refunded' => 'bg-primary',
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
}

function paymentMethodBadge(?string $method): string
{
    $icons = [
        'bkash' => 'bkash',
        'nagad' => 'nagad',
        'rocket' => 'rocket',
        'card' => 'credit-card',
        'visa' => 'cc-visa',
        'mastercard' => 'cc-mastercard',
        'bank' => 'university',
        'upay' => 'mobile-alt',
        'surecash' => 'wallet',
        'mcash' => 'money-bill-wave',
    ];

    $icon = $icons[$method] ?? 'credit-card';
    $label = ucfirst($method);

    return '<span class="badge bg-light text-dark border d-inline-flex align-items-center gap-1">
        <i class="bi bi-' . $icon . '"></i> ' . $label . '
    </span>';
}

function h(?string $string): string
{
    if ($string === null) {
        return '';
    }
    return Security::sanitizeInput($string);
}

function csrf_token(): string
{
    return Security::getCsrfToken();
}

function csrf_field(): string
{
    return Security::csrfField();
}

function generate_idempotency_key(): string
{
    return Security::generateIdempotencyKey();
}

function old(string $key, mixed $default = ''): mixed
{
    return Session::get('_old_' . $key, $default);
}

function setOld(array $data): void
{
    foreach ($data as $key => $value) {
        Session::set('_old_' . $key, $value);
    }
}

function flash(string $key, mixed $value = null): mixed
{
    return Session::flash($key, $value);
}

/**
 * Render (and consume) all pending flash messages as Bootstrap alerts.
 */
function flash_alerts(): string
{
    $html = '';
    foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $class) {
        $message = flash($key);
        if ($message !== null && $message !== '') {
            $html .= '<div class="alert alert-' . $class . ' alert-dismissible fade show" role="alert">'
                . h((string)$message)
                . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
    }
    return $html;
}

function hasFlash(string $key): bool
{
    return Session::has('_flash_' . $key);
}

function config(string $key, mixed $default = null): mixed
{
    $db = Database::getInstance();
    $setting = $db->fetchOne("SELECT setting_value, setting_type FROM settings WHERE setting_key = ?", [$key]);
    if (!$setting) {
        return $default;
    }
    switch ($setting['setting_type']) {
        case 'integer': return (int)$setting['setting_value'];
        case 'boolean': return filter_var($setting['setting_value'], FILTER_VALIDATE_BOOLEAN);
        case 'json':
        case 'array': return json_decode($setting['setting_value'], true);
        default: return $setting['setting_value'];
    }
}

function setConfig(string $key, mixed $value, string $type = 'string'): bool
{
    $db = Database::getInstance();
    $valueStr = match ($type) {
        'integer' => (string)(int)$value,
        'boolean' => $value ? '1' : '0',
        'json', 'array' => json_encode($value),
        default => (string)$value,
    };
    return $db->update('settings', ['setting_value' => $valueStr, 'setting_type' => $type], 'setting_key = ?', [$key]) > 0;
}

function db(): Database
{
    return Database::getInstance();
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse(string $message, int $code = 400, array $errors = []): void
{
    jsonResponse(['success' => false, 'message' => $message, 'errors' => $errors], $code);
}

function successResponse(string $message, array $data = [], int $code = 200): void
{
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data], $code);
}

function redirect(string $url, int $code = 302): void
{
    header('Location: ' . $url, true, $code);
    exit;
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $messages = [
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        500 => 'Internal Server Error',
    ];
    $title = $messages[$code] ?? 'Error';
    if (defined('IS_PRODUCTION') && IS_PRODUCTION) {
        exit;
    }
    echo "<h1>{$code} {$title}</h1>";
    if ($message) {
        echo "<p>{$message}</p>";
    }
    exit;
}

function auth_check(): bool
{
    return Auth::check();
}

function auth_user(): ?array
{
    return Auth::user();
}

function auth_id(): ?int
{
    return Auth::id();
}

function auth_role(): ?string
{
    return Auth::role();
}

function auth_is_admin(): bool
{
    return Auth::isAdmin();
}

function auth_is_super_admin(): bool
{
    return Auth::isSuperAdmin();
}

function auth_require_auth(): void
{
    Auth::requireAuth();
}

function auth_require_admin(): void
{
    Auth::requireAdmin();
}

function auth_require_super_admin(): void
{
    Auth::requireSuperAdmin();
}

function auth_login(array $user, bool $remember = false): void
{
    Auth::login($user, $remember);
}

function auth_logout(): void
{
    Auth::logout();
}

function logger_debug(string $message, array $context = []): void
{
    \PaymentGateway\Logger::debug($message, $context);
}

function logger_info(string $message, array $context = []): void
{
    \PaymentGateway\Logger::info($message, $context);
}

function logger_notice(string $message, array $context = []): void
{
    \PaymentGateway\Logger::notice($message, $context);
}

function logger_warning(string $message, array $context = []): void
{
    \PaymentGateway\Logger::warning($message, $context);
}

function logger_error(string $message, array $context = []): void
{
    \PaymentGateway\Logger::error($message, $context);
}

function logger_critical(string $message, array $context = []): void
{
    \PaymentGateway\Logger::critical($message, $context);
}

function logger_alert(string $message, array $context = []): void
{
    \PaymentGateway\Logger::alert($message, $context);
}

function logger_emergency(string $message, array $context = []): void
{
    \PaymentGateway\Logger::emergency($message, $context);
}

function logger_payment(string $message, array $context = []): void
{
    \PaymentGateway\Logger::payment($message, $context);
}

function logger_gateway(string $gateway, string $message, array $context = []): void
{
    \PaymentGateway\Logger::gateway($gateway, $message, $context);
}

function logger_security(string $message, array $context = []): void
{
    \PaymentGateway\Logger::security($message, $context);
}