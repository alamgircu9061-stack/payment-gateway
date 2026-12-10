<?php
/**
 * Admin Clear Cache
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token');
    redirect(route('admin_settings'));
}

$cacheDir = CACHE_PATH;
if (is_dir($cacheDir)) {
    $files = glob($cacheDir . '/*');
    foreach ($files as $file) {
        if (is_file($file)) @unlink($file);
    }
}

GatewayFactory::clearCache();

flash('success', 'Cache cleared successfully');
redirect(route('admin_settings'));
