<?php
/**
 * Admin Reset Demo Data
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_super_admin();

// Destructive demo-data reset is never allowed on a production install.
if (IS_PRODUCTION) {
    http_response_code(403);
    exit('Reset is disabled in production');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token');
    redirect(route('admin_settings'));
}

if (($_POST['confirm_text'] ?? '') !== 'RESET') {
    flash('error', 'Confirmation text does not match');
    redirect(route('admin_settings'));
}

if (!isset($_POST['confirm']) || $_POST['confirm'] !== 'yes') {
    flash('error', 'Confirmation required');
    redirect(route('admin_settings'));
}

try {
    // Children first; foreign key checks are disabled so TRUNCATE works on referenced tables.
    $tables = [
        'payment_logs', 'webhook_events', 'refunds', 'transactions',
        'order_items', 'orders', 'customers', 'admin_sessions'
    ];

    $pdo = db()->getPdo();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach ($tables as $table) {
            $pdo->exec("TRUNCATE TABLE `$table`");
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    // Admins, gateways and settings are intentionally kept, so nothing needs re-seeding.
    GatewayFactory::clearCache();
    flash('success', 'All demo data reset successfully');
} catch (\Throwable $e) {
    flash('error', 'Reset failed: ' . $e->getMessage());
}

redirect(route('admin_settings'));

