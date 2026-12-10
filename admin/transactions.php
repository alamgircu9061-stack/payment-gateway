<?php
/**
 * Admin Transactions Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$gatewayFilter = $_GET['gateway'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$export = $_GET['export'] ?? false;

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (t.transaction_uid LIKE ? OR t.gateway_transaction_id LIKE ? OR t.customer_name LIKE ? OR t.customer_email LIKE ? OR t.customer_phone LIKE ? OR o.order_uid LIKE ?)";
    $searchTerm = "%{$search}%";
    for ($i = 0; $i < 6; $i++) $params[] = $searchTerm;
}
if ($statusFilter) {
    $where .= " AND t.status = ?";
    $params[] = $statusFilter;
}
if ($methodFilter) {
    $where .= " AND t.payment_method = ?";
    $params[] = $methodFilter;
}
if ($gatewayFilter) {
    $where .= " AND pg.slug = ?";
    $params[] = $gatewayFilter;
}
if ($dateFrom) {
    $where .= " AND DATE(t.created_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where .= " AND DATE(t.created_at) <= ?";
    $params[] = $dateTo;
}

$countSql = "
    SELECT COUNT(*)
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE {$where}
";
$total = db()->fetchColumn($countSql, $params);
$totalPages = ceil($total / $perPage);

if ($export) {
    $transactions = db()->fetchAll("
        SELECT t.*, o.order_uid, pg.name as gateway_name, pg.slug as gateway_slug
        FROM transactions t
        LEFT JOIN orders o ON t.order_id = o.id
        LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
        WHERE {$where}
        ORDER BY t.created_at DESC
    ", $params);

    $filename = 'transactions_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Transaction ID', 'Order ID', 'Customer Name', 'Customer Email', 'Customer Phone',
        'Amount', 'Currency', 'Payment Method', 'Gateway', 'Gateway Transaction ID',
        'Status', 'Created At', 'Paid At', 'Failed At', 'IP Address'
    ], ',', '"', '\\');

    foreach ($transactions as $txn) {
        fputcsv($output, [
            $txn['transaction_uid'],
            $txn['order_uid'] ?? '',
            $txn['customer_name'],
            $txn['customer_email'],
            $txn['customer_phone'],
            $txn['amount'],
            $txn['currency'],
            $txn['payment_method'],
            $txn['gateway_name'] ?? '',
            $txn['gateway_transaction_id'] ?? '',
            $txn['status'],
            $txn['created_at'],
            $txn['paid_at'] ?? '',
            $txn['failed_at'] ?? '',
            $txn['ip_address'] ?? '',
        ], ',', '"', '\\');
    }
    fclose($output);
    exit;
}

$transactions = db()->fetchAll("
    SELECT t.*, o.order_uid, pg.name as gateway_name, pg.slug as gateway_slug
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE {$where}
    ORDER BY t.created_at DESC
    LIMIT ? OFFSET ?
", [...$params, $perPage, $offset]);

$statuses = ['initiated', 'pending', 'processing', 'success', 'failed', 'cancelled', 'refunded', 'partially_refunded'];
$methods = ['bkash', 'nagad', 'rocket', 'card', 'bank', 'visa', 'mastercard', 'upay', 'surecash', 'mcash'];
$gateways = db()->fetchAll("SELECT slug, name FROM payment_gateways WHERE is_active = 1");

$pageTitle = 'Transactions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/admin.css') ?>" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= route('admin_dashboard') ?>">
                <i class="bi bi-shield-lock me-2"></i><?= h(config('site_name', APP_NAME)) ?> Admin
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_transactions') ?>"><i class="bi bi-credit-card me-1"></i>Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_orders') ?>"><i class="bi bi-bag me-1"></i>Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_customers') ?>"><i class="bi bi-people me-1"></i>Customers</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_gateways') ?>"><i class="bi bi-plug me-1"></i>Gateways</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_refunds') ?>"><i class="bi bi-arrow-return-left me-1"></i>Refunds</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_settings') ?>"><i class="bi bi-gear me-1"></i>Settings</a></li>
                </ul>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="mb-0"><i class="bi bi-credit-card me-2"></i>Transactions</h2>
                        <p class="text-muted mb-0"><?= nf($total) ?> transactions found</p>
                    </div>
                    <a href="<?= route('admin_transactions', array_merge($_GET, ['export' => 1])) ?>" class="btn btn-success">
                        <i class="bi bi-download me-1"></i>Export CSV
                    </a>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3" id="filterForm">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?= h($search) ?>" placeholder="Transaction ID, Customer, Email, Phone, Order ID...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <?php foreach ($statuses as $status): ?>
                            <option value="<?= h($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Method</label>
                        <select class="form-select" name="method">
                            <option value="">All Methods</option>
                            <?php foreach ($methods as $method): ?>
                            <option value="<?= h($method) ?>" <?= $methodFilter === $method ? 'selected' : '' ?>><?= ucfirst($method) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Gateway</label>
                        <select class="form-select" name="gateway">
                            <option value="">All Gateways</option>
                            <?php foreach ($gateways as $gw): ?>
                            <option value="<?= h($gw['slug']) ?>" <?= $gatewayFilter === $gw['slug'] ? 'selected' : '' ?>><?= h($gw['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date From</label>
                        <input type="date" class="form-control" name="date_from" value="<?= h($dateFrom) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date To</label>
                        <input type="date" class="form-control" name="date_to" value="<?= h($dateTo) ?>">
                    </div>
                    <div class="col-md-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                            <a href="<?= route('admin_transactions') ?>" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-credit-card fs-1 text-muted"></i>
                    <p class="mt-2 text-muted">No transactions found</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Transaction ID</th>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Gateway</th>
                                <th>Gateway Ref</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $txn): ?>
                            <tr>
                                <td><code><?= h($txn['transaction_uid']) ?></code></td>
                                <td><?= h($txn['order_uid'] ?? 'N/A') ?></td>
                                <td>
                                    <div><?= h($txn['customer_name']) ?></div>
                                    <small class="text-muted"><?= h($txn['customer_email']) ?></small>
                                </td>
                                <td class="fw-bold"><?= formatCurrency($txn['amount']) ?></td>
                                <td><?= paymentMethodBadge($txn['payment_method']) ?></td>
                                <td><?= h($txn['gateway_name'] ?? 'N/A') ?></td>
                                <td><code class="text-muted"><?= h($txn['gateway_transaction_id'] ?? 'N/A') ?></code></td>
                                <td><?= statusBadge($txn['status']) ?></td>
                                <td><?= formatDate($txn['created_at'], 'd M Y H:i') ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= route('admin_transaction_detail', ['id' => $txn['id']]) ?>" class="btn btn-outline-primary" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button class="btn btn-outline-secondary" onclick="viewLogs(<?= $txn['id'] ?>)" title="View Logs">
                                            <i class="bi bi-journal-text"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="card-footer">
                    <nav aria-label="Pagination">
                        <ul class="pagination pagination-sm mb-0 justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                            </li>
                            <?php endif; ?>

                            <?php
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Logs Modal -->
    <div class="modal fade" id="logsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payment Logs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="logsModalBody">
                    Loading...
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewLogs(transactionId) {
            const modal = new bootstrap.Modal(document.getElementById('logsModal'));
            const body = document.getElementById('logsModalBody');
            body.innerHTML = 'Loading...';
            modal.show();

            fetch('<?= route('admin_transaction_logs') ?>?id=' + transactionId)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead class="table-light"><tr><th>Type</th><th>URL</th><th>Status</th><th>Time</th><th>Error</th></tr></thead><tbody>';
                        data.logs.forEach(log => {
                            html += `<tr>
                                <td><span class="badge bg-secondary">${log.request_type}</span></td>
                                <td><small>${log.request_url}</small></td>
                                <td>${log.response_code >= 200 && log.response_code < 300 ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Error</span>'}</td>
                                <td>${log.created_at}</td>
                                <td>${log.error_message ? '<small class="text-danger">' + log.error_message + '</small>' : ''}</td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        body.innerHTML = html;
                    } else {
                        body.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
                    }
                })
                .catch(() => {
                    body.innerHTML = '<div class="alert alert-danger">Failed to load logs</div>';
                });
        }
    </script>
</body>
</html>
