<?php
/**
 * Admin Reject Refund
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
    redirect(route('admin_refunds'));
}

$id = (int)($_POST['refund_id'] ?? 0);
if (!$id) {
    redirect(route('admin_refunds'));
}

$updated = db()->update('refunds', ['status' => 'rejected', 'processed_at' => date('Y-m-d H:i:s')], "id = ? AND status = 'requested'", [$id]);

flash($updated ? 'success' : 'error', $updated ? 'Refund rejected' : 'Refund not found or not in requested status');
redirect(route('admin_refund_detail', ['id' => $id]));
