<?php
/**
 * Customer Payment History
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

$user = auth_user();
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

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

$countSql = "
    SELECT COUNT(*)
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    WHERE {$where}
";
$total = db()->fetchColumn($countSql, $params);

$transactions = db()->fetchAll("
    SELECT t.*, o.order_uid
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    WHERE {$where}
    ORDER BY t.created_at DESC
    LIMIT ? OFFSET ?
", [...$params, $perPage, $offset]);

$totalPages = ceil($total / $perPage);

$statuses = ['initiated', 'pending', 'processing', 'success', 'failed', 'cancelled', 'refunded', 'partially_refunded'];
$methods = ['bkash', 'nagad', 'rocket', 'card', 'bank', 'visa', 'mastercard', 'upay', 'surecash', 'mcash'];

$pageTitle = 'Payment History';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> - <?= h(config('site_name', APP_NAME)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?= route('home') ?>">
                <i class="bi bi-credit-card-2-front me-2"></i><?= h(config('site_name', APP_NAME)) ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= route('dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= route('payment_history') ?>"><i class="bi bi-clock-history me-1"></i>Payment History</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('profile') ?>"><i class="bi bi-person me-1"></i>Profile</a></li>
                </ul>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle me-1"></i><?= h($user['name']) ?>
                    </span>
                    <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-0"><i class="bi bi-clock-history me-2"></i>Payment History</h2>
                <p class="text-muted">View and manage all your payment transactions</p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?= h($search) ?>" placeholder="Transaction ID, Order ID...">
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
                        <label class="form-label">Date From</label>
                        <input type="date" class="form-control" name="date_from" value="<?= h($dateFrom) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date To</label>
                        <input type="date" class="form-control" name="date_to" value="<?= h($dateTo) ?>">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
                    </div>
                    <div class="col-md-12">
                        <a href="<?= route('payment_history') ?>" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Transactions (<?= $total ?> total)</h5>
                <?php if ($total > 0): ?>
                <a href="<?= route('export_history') . '?' . http_build_query($_GET) ?>" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-receipt fs-1 text-muted"></i>
                    <p class="mt-2 text-muted">No transactions found</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Transaction ID</th>
                                <th>Order</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Gateway Ref</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $txn): ?>
                            <tr>
                                <td><code><?= h($txn['transaction_uid']) ?></code></td>
                                <td><?= h($txn['order_uid'] ?? 'N/A') ?></td>
                                <td class="fw-bold"><?= formatCurrency($txn['amount']) ?></td>
                                <td><?= paymentMethodBadge($txn['payment_method']) ?></td>
                                <td><?= statusBadge($txn['status']) ?></td>
                                <td><code class="text-muted"><?= h($txn['gateway_transaction_id'] ?? 'N/A') ?></code></td>
                                <td><?= formatDate($txn['created_at']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= route('receipt', ['tid' => $txn['transaction_uid']]) ?>" class="btn btn-outline-secondary" title="Download Receipt">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <a href="<?= route('transaction_detail', ['tid' => $txn['transaction_uid']]) ?>" class="btn btn-outline-primary" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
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

    <footer class="bg-light py-4 mt-5">
        <div class="container text-center text-muted">
            <small>&copy; <?= date('Y') ?> <?= h(config('site_name', APP_NAME)) ?>. All rights reserved.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>