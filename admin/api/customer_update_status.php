<?php
/**
 * Admin Customer Update Status
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
    jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 400);
}

$id = (int)($_POST['customer_id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!$id || !$status) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
}

$validStatuses = ['active', 'inactive', 'banned'];
if (!in_array($status, $validStatuses, true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid status'], 400);
}

$updated = db()->update('customers', ['status' => $status], 'id = ?', [$id]);

if ($updated) {
    flash('success', 'Customer status updated');
} else {
    flash('error', 'Customer not found');
}

redirect(route('admin_customer_detail', ['id' => $id]));

