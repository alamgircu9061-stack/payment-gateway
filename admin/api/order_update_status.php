<?php
/**
 * Admin Order Update Status API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$id = (int)($_POST['order_id'] ?? 0);
$back = route('admin_order_detail', ['id' => $id]);

if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token');
    redirect($back);
}

$status = $_POST['status'] ?? '';
$validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];

if (!$id || !in_array($status, $validStatuses, true)) {
    flash('error', 'Invalid order or status');
    redirect($back);
}

db()->update('orders', ['status' => $status], 'id = ?', [$id]);
flash('success', 'Order status updated');
redirect($back);
