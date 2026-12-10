<?php
/**
 * Admin Clear Old Logs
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

$logDir = LOGS_PATH;
if (is_dir($logDir)) {
    $files = glob($logDir . '/app-*.log');
    $cutoff = time() - (LOG_MAX_FILES * 86400);
    foreach ($files as $file) {
        if (filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
}

flash('success', 'Old logs cleared successfully');
redirect(route('admin_settings'));
