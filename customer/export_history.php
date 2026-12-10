<?php
/**
 * Customer Export Payment History
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

$user = auth_user();
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

$where = "t.customer_id = ?";
$params = [$user['id']];

if ($statusFilter) {
    $where .= " AND t.status = ?";
    $params[] = $statusFilter;
}
if ($methodFilter) {
    $where .= " AND t.payment_method = ?";
    $params[] = $methodFilter;
}
if ($dateFrom) {
    $where .= " AND DATE(t.created_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where .= " AND DATE(t.created_at) <= ?";
    $params[] = $dateTo;
}
if ($search) {
    $where .= " AND (t.transaction_uid LIKE ? OR t.gateway_transaction_id LIKE ? OR o.order_uid LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$transactions = db()->fetchAll("
    SELECT t.*, o.order_uid
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    WHERE {$where}
    ORDER BY t.created_at DESC
", $params);

$filename = 'payment_history_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fputcsv($output, [
    'Transaction ID', 'Order ID', 'Amount', 'Currency', 'Payment Method',
    'Gateway Transaction ID', 'Status', 'Created At', 'Paid At'
], ',', '"', '\\');

foreach ($transactions as $txn) {
    fputcsv($output, [
        $txn['transaction_uid'],
        $txn['order_uid'] ?? '',
        $txn['amount'],
        $txn['currency'],
        $txn['payment_method'],
        $txn['gateway_transaction_id'] ?? '',
        $txn['status'],
        $txn['created_at'],
        $txn['paid_at'] ?? '',
    ], ',', '"', '\\');
}
fclose($output);
exit;