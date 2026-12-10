<?php
/**
 * Admin Customer Detail
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect(route('admin_customers'));
}

$customer = db()->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]);

if (!$customer) {
    redirect(route('admin_customers'));
}

$transactions = db()->fetchAll("
    SELECT t.*, o.order_uid, pg.name as gateway_name
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE t.customer_id = ?
    ORDER BY t.created_at DESC
    LIMIT 20
", [$id]);

$orders = db()->fetchAll("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 10", [$id]);

$pageTitle = 'Customer Details';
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
        <?= flash_alerts() ?>
        <div class="row mb-4">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= route('admin_dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= route('admin_customers') ?>">Customers</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Customer Details</li>
                    </ol>
                </nav>
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Customer Details</h2>
                    <a href="<?= route('admin_customers') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer Info</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Customer ID:</strong> <code><?= h($customer['customer_uid']) ?></code></p>
                        <p class="mb-1"><strong>Name:</strong> <?= h($customer['first_name'] . ' ' . $customer['last_name']) ?></p>
                        <p class="mb-1"><strong>Email:</strong> <a href="mailto:<?= h($customer['email']) ?>"><?= h($customer['email']) ?></a></p>
                        <p class="mb-1"><strong>Phone:</strong> <a href="tel:<?= h($customer['phone']) ?>"><?= h($customer['phone']) ?></a></p>
                        <p class="mb-1"><strong>Status:</strong> <span class="badge bg-<?= match($customer['status']) { 'active' => 'success', 'inactive' => 'secondary', 'banned' => 'danger', default => 'secondary' } ?>"><?= ucfirst($customer['status']) ?></span></p>
                        <p class="mb-1"><strong>Verified:</strong> <?= $customer['is_verified'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-warning">No</span>' ?></p>
                        <p class="mb-1"><strong>Joined:</strong> <?= formatDate($customer['created_at']) ?></p>
                        <p class="mb-0"><strong>Last Login:</strong> <?= $customer['last_login'] ? formatDate($customer['last_login']) : 'Never' ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-gear me-2"></i>Actions</h5></div>
                    <div class="card-body d-grid gap-2">
                        <form method="POST" action="<?= route('admin_customer_update_status') ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
                            <select class="form-select mb-2" name="status" onchange="this.form.submit()">
                                <option value="active" <?= $customer['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $customer['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="banned" <?= $customer['status'] === 'banned' ? 'selected' : '' ?>>Banned</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Recent Transactions</h5>
                        <a href="<?= route('admin_transactions', ['search' => $customer['email']]) ?>" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($transactions)): ?>
                        <div class="text-center py-3 text-muted">No transactions</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Transaction ID</th><th>Order</th><th>Amount</th><th>Method</th><th>Gateway</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $txn): ?>
                                    <tr>
                                        <td><code><?= h($txn['transaction_uid']) ?></code></td>
                                        <td><?= h($txn['order_uid'] ?? 'N/A') ?></td>
                                        <td class="fw-bold"><?= formatCurrency($txn['amount']) ?></td>
                                        <td><?= paymentMethodBadge($txn['payment_method']) ?></td>
                                        <td><?= h($txn['gateway_name'] ?? 'N/A') ?></td>
                                        <td><?= statusBadge($txn['status']) ?></td>
                                        <td><?= formatDate($txn['created_at'], 'd M Y H:i') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-bag me-2"></i>Recent Orders</h5>
                        <a href="<?= route('admin_orders', ['search' => $customer['email']]) ?>" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($orders)): ?>
                        <div class="text-center py-3 text-muted">No orders</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Order ID</th><th>Total</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><a href="<?= route('admin_order_detail', ['id' => $order['id']]) ?>"><code><?= h($order['order_uid']) ?></code></a></td>
                                        <td class="fw-bold"><?= formatCurrency($order['total_amount']) ?></td>
                                        <td><span class="badge bg-<?= match($order['status']) { 'pending' => 'warning', 'confirmed' => 'info', 'processing' => 'primary', 'shipped' => 'secondary', 'delivered' => 'success', 'cancelled' => 'danger', 'refunded' => 'dark', default => 'secondary' } ?>"><?= ucfirst($order['status']) ?></span></td>
                                        <td><?= formatDate($order['created_at'], 'd M Y') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
