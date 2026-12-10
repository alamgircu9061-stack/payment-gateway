<?php
/**
 * Admin Refunds Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (r.refund_uid LIKE ? OR r.gateway_refund_id LIKE ? OR t.transaction_uid LIKE ? OR o.order_uid LIKE ? OR r.customer_name LIKE ?)";
    $searchTerm = "%{$search}%";
    for ($i = 0; $i < 5; $i++) $params[] = $searchTerm;
}
if ($statusFilter) {
    $where .= " AND r.status = ?";
    $params[] = $statusFilter;
}
if ($dateFrom) {
    $where .= " AND DATE(r.created_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where .= " AND DATE(r.created_at) <= ?";
    $params[] = $dateTo;
}

$countSql = "
    SELECT COUNT(*)
    FROM refunds r
    LEFT JOIN transactions t ON r.transaction_id = t.id
    LEFT JOIN orders o ON r.order_id = o.id
    WHERE {$where}
";
$total = db()->fetchColumn($countSql, $params);
$totalPages = ceil($total / $perPage);

$refunds = db()->fetchAll("
    SELECT r.*, t.transaction_uid, t.amount as txn_amount, o.order_uid,
           pg.name as gateway_name
    FROM refunds r
    LEFT JOIN transactions t ON r.transaction_id = t.id
    LEFT JOIN orders o ON r.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE {$where}
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
", [...$params, $perPage, $offset]);

$statuses = ['requested', 'approved', 'processing', 'completed', 'failed', 'rejected'];

$pageTitle = 'Refunds';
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
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_transactions') ?>"><i class="bi bi-credit-card me-1"></i>Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_orders') ?>"><i class="bi bi-bag me-1"></i>Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_customers') ?>"><i class="bi bi-people me-1"></i>Customers</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_gateways') ?>"><i class="bi bi-plug me-1"></i>Gateways</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_refunds') ?>"><i class="bi bi-arrow-return-left me-1"></i>Refunds</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_settings') ?>"><i class="bi bi-gear me-1"></i>Settings</a></li>
                </ul>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <?= flash_alerts() ?>
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-0"><i class="bi bi-arrow-return-left me-2"></i>Refunds</h2>
                <p class="text-muted mb-0"><?= nf($total) ?> refunds found</p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?= h($search) ?>" placeholder="Refund ID, Transaction ID, Order ID...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <?php foreach ($statuses as $status): ?>
                            <option value="<?= h($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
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
                            <a href="<?= route('admin_refunds') ?>" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($refunds)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-arrow-return-left fs-1 text-muted"></i>
                    <p class="mt-2 text-muted">No refunds found</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Refund ID</th>
                                <th>Transaction</th>
                                <th>Order</th>
                                <th>Amount</th>
                                <th>Gateway</th>
                                <th>Gateway Ref</th>
                                <th>Status</th>
                                <th>Reason</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($refunds as $refund): ?>
                            <tr>
                                <td><code><?= h($refund['refund_uid']) ?></code></td>
                                <td><code><?= h($refund['transaction_uid'] ?? 'N/A') ?></code></td>
                                <td><?= h($refund['order_uid'] ?? 'N/A') ?></td>
                                <td class="fw-bold"><?= formatCurrency($refund['amount']) ?></td>
                                <td><?= h($refund['gateway_name'] ?? 'N/A') ?></td>
                                <td><code class="text-muted"><?= h($refund['gateway_refund_id'] ?? 'N/A') ?></code></td>
                                <td><?= statusBadge($refund['status']) ?></td>
                                <td><small><?= h(substr($refund['reason'], 0, 50)) ?><?= strlen($refund['reason']) > 50 ? '...' : '' ?></small></td>
                                <td><?= formatDate($refund['created_at'], 'd M Y H:i') ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= route('admin_refund_detail', ['id' => $refund['id']]) ?>" class="btn btn-outline-primary" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($refund['status'] === 'requested'): ?>
                                        <form method="POST" action="<?= route('admin_refund_process') ?>" class="d-inline" onsubmit="return confirm('Send this refund to the payment gateway now?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="refund_id" value="<?= (int)$refund['id'] ?>">
                                            <button type="submit" class="btn btn-outline-success" title="Process Refund"><i class="bi bi-play"></i></button>
                                        </form>
                                        <?php endif; ?>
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
                            <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a></li>
                            <?php endif; ?>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a></li>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                            <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
