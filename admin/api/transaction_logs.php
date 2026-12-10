<?php
/**
 * Admin Transaction Logs API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_admin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    jsonResponse(['success' => false, 'message' => 'Invalid transaction ID'], 400);
}

$logs = db()->fetchAll("
    SELECT * FROM payment_logs
    WHERE transaction_id = ?
    ORDER BY created_at DESC
", [$id]);

jsonResponse(['success' => true, 'logs' => $logs]);
