<?php
/**
 * Admin Customers Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? OR customer_uid LIKE ?)";
    $searchTerm = "%{$search}%";
    for ($i = 0; $i < 5; $i++) $params[] = $searchTerm;
}
if ($statusFilter) {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
}

$countSql = "SELECT COUNT(*) FROM customers WHERE {$where}";
$total = db()->fetchColumn($countSql, $params);
$totalPages = ceil($total / $perPage);

$customers = db()->fetchAll("
    SELECT c.*,
           (SELECT COUNT(*) FROM transactions WHERE customer_id = c.id) as transaction_count,
           (SELECT SUM(amount) FROM transactions WHERE customer_id = c.id AND status = 'success') as total_spent,
           (SELECT MAX(created_at) FROM transactions WHERE customer_id = c.id) as last_transaction
    FROM customers c
    WHERE {$where}
    ORDER BY c.created_at DESC
    LIMIT ? OFFSET ?
", [...$params, $perPage, $offset]);

$statuses = ['active', 'inactive', 'banned'];

$pageTitle = 'Customers';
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
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_customers') ?>"><i class="bi bi-people me-1"></i>Customers</a></li>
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
                <h2 class="mb-0"><i class="bi bi-people me-2"></i>Customers</h2>
                <p class="text-muted mb-0"><?= nf($total) ?> customers found</p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?= h($search) ?>" placeholder="Name, Email, Phone, Customer ID...">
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
                    <div class="col-md-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                            <a href="<?= route('admin_customers') ?>" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($customers)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-people fs-1 text-muted"></i>
                    <p class="mt-2 text-muted">No customers found</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Customer ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Transactions</th>
                                <th>Total Spent</th>
                                <th>Last Transaction</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><code><?= h($customer['customer_uid']) ?></code></td>
                                <td><?= h($customer['first_name'] . ' ' . $customer['last_name']) ?></td>
                                <td><?= h($customer['email']) ?></td>
                                <td><?= h($customer['phone']) ?></td>
                                <td><?= nf($customer['transaction_count']) ?></td>
                                <td class="fw-bold"><?= formatCurrency($customer['total_spent'] ?? 0) ?></td>
                                <td><?= $customer['last_transaction'] ? formatDate($customer['last_transaction'], 'd M Y') : '-' ?></td>
                                <td>
                                    <span class="badge bg-<?= match($customer['status']) {
                                        'active' => 'success',
                                        'inactive' => 'secondary',
                                        'banned' => 'danger',
                                        default => 'secondary'
                                    } ?>"><?= ucfirst($customer['status']) ?></span>
                                </td>
                                <td><?= formatDate($customer['created_at'], 'd M Y') ?></td>
                                <td class="text-end">
                                    <a href="<?= route('admin_customer_detail', ['id' => $customer['id']]) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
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
