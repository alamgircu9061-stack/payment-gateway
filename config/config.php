<?php
/**
 * Payment Gateway System - Configuration
 * Copy this file to config.local.php and modify for your environment
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Direct access forbidden');
}

// Load local config FIRST so its putenv() values are visible to everything below
$localConfig = __DIR__ . '/config.local.php';
if (file_exists($localConfig)) {
    require_once $localConfig;
}

// Environment detection
$env = getenv('APP_ENV') ?: 'development';
define('APP_ENV', $env);
define('IS_PRODUCTION', $env === 'production');
define('IS_DEVELOPMENT', $env === 'development');

// Application settings
define('APP_NAME', 'Payment Gateway System');
define('APP_VERSION', '1.0.0');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/payment-gateway');
define('APP_TIMEZONE', 'Asia/Dhaka');
define('APP_LOCALE', 'en_US');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('CUSTOMER_PATH', ROOT_PATH . '/customer');
define('API_PATH', ROOT_PATH . '/api');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('SQL_PATH', ROOT_PATH . '/sql');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LIFETIME', 3600);
define('SESSION_NAME', 'pgw_session');
define('SESSION_LIFETIME', 7200);
define('SESSION_SECURE', IS_PRODUCTION);
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');

// Password hashing
define('PASSWORD_ALGO', PASSWORD_ARGON2ID);
define('PASSWORD_OPTIONS', ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]);

// Database
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'payment_gateway');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    (defined('Pdo\\Mysql::ATTR_INIT_COMMAND') ? \Pdo\Mysql::ATTR_INIT_COMMAND : PDO::MYSQL_ATTR_INIT_COMMAND) => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    PDO::ATTR_PERSISTENT => false,
]);

// Logging
define('LOG_LEVEL', IS_PRODUCTION ? 'error' : 'debug');
define('LOG_FILE', LOGS_PATH . '/app-' . date('Y-m-d') . '.log');
define('LOG_MAX_FILES', 30);

// Payment Gateway Settings
define('DEFAULT_GATEWAY', 'sslcommerz');
define('CURRENCY', 'BDT');
define('APP_CURRENCY_SYMBOL', '৳');
define('CURRENCY_DECIMALS', 2);

// Transaction Prefixes
define('ORDER_PREFIX', 'ORD');
define('TRANSACTION_PREFIX', 'TXN');
define('REFUND_PREFIX', 'REF');
define('RECEIPT_PREFIX', 'RCP');

// Email (configure for production)
define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
define('MAIL_PORT', (int)(getenv('MAIL_PORT') ?: 587));
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: 'noreply@example.com');
define('MAIL_FROM_NAME', APP_NAME);

// Rate Limiting
define('RATE_LIMIT_LOGIN', 5);
define('RATE_LIMIT_LOGIN_WINDOW', 900);
define('RATE_LIMIT_API', 60);
define('RATE_LIMIT_API_WINDOW', 60);

// File Uploads
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_URL', APP_URL . '/uploads');

// Pagination
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Cache (using file-based for simplicity)
define('CACHE_PATH', ROOT_PATH . '/cache');
define('CACHE_TTL', 3600);

// Maintenance
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_ALLOWED_IPS', ['127.0.0.1', '::1']);

// Feature Flags
define('ENABLE_TWO_FACTOR', true);
define('ENABLE_EMAIL_VERIFICATION', true);
define('ENABLE_REFUNDS', true);
define('ENABLE_WEBHOOKS', true);
define('ENABLE_PAYMENT_LOGS', true);

// Error Handling
if (IS_PRODUCTION) {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOG_FILE);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    ini_set('error_log', LOG_FILE);
}

// Timezone
date_default_timezone_set(APP_TIMEZONE);
