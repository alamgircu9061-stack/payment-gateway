<?php
/**
 * Admin Order Detail
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect(route('admin_orders'));
}

$order = db()->fetchOne("SELECT * FROM orders WHERE id = ?", [$id]);

if (!$order) {
    redirect(route('admin_orders'));
}

$items = db()->fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$id]);
$transactions = db()->fetchAll("
    SELECT t.*, pg.name as gateway_name
    FROM transactions t
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE t.order_id = ?
    ORDER BY t.created_at DESC
", [$id]);

$pageTitle = 'Order Details';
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
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_orders') ?>"><i class="bi bi-bag me-1"></i>Orders</a></li>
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
        <?= flash_alerts() ?>
        <div class="row mb-4">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= route('admin_dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= route('admin_orders') ?>">Orders</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Order Details</li>
                    </ol>
                </nav>
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Order #<?= h($order['order_uid']) ?></h2>
                    <a href="<?= route('admin_orders') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Order Information</h5>
                        <span class="badge bg-<?= match($order['status']) {
                            'pending' => 'warning',
                            'confirmed' => 'info',
                            'processing' => 'primary',
                            'shipped' => 'secondary',
                            'delivered' => 'success',
                            'cancelled' => 'danger',
                            'refunded' => 'dark',
                            default => 'secondary'
                        } ?>"><?= ucfirst($order['status']) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Order ID</strong></div>
                            <div class="col-md-6"><code><?= h($order['order_uid']) ?></code></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Total Amount</strong></div>
                            <div class="col-md-6 text-primary fw-bold fs-5"><?= formatCurrency($order['total_amount']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Subtotal</strong></div>
                            <div class="col-md-6"><?= formatCurrency($order['subtotal']) ?></div>
                        </div>
                        <?php if ($order['tax_amount'] > 0): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Tax</strong></div>
                            <div class="col-md-6"><?= formatCurrency($order['tax_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['shipping_amount'] > 0): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Shipping</strong></div>
                            <div class="col-md-6"><?= formatCurrency($order['shipping_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Discount</strong></div>
                            <div class="col-md-6 text-success">-<?= formatCurrency($order['discount_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Currency</strong></div>
                            <div class="col-md-6"><?= h($order['currency']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Created At</strong></div>
                            <div class="col-md-6"><?= formatDate($order['created_at']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Updated At</strong></div>
                            <div class="col-md-6"><?= formatDate($order['updated_at']) ?></div>
                        </div>
                        <?php if ($order['notes']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Notes</strong></div>
                            <div class="col-md-6"><?= h($order['notes']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-box me-2"></i>Order Items</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?= h($item['product_name']) ?></td>
                                        <td class="text-end"><?= (int)$item['quantity'] ?></td>
                                        <td class="text-end"><?= formatCurrency($item['unit_price']) ?></td>
                                        <td class="text-end fw-bold"><?= formatCurrency($item['total_price']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Transactions</h5></div>
                    <div class="card-body p-0">
                        <?php if (empty($transactions)): ?>
                        <div class="text-center py-3 text-muted">No transactions yet</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>Transaction ID</th><th>Gateway</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $txn): ?>
                                    <tr>
                                        <td><code><?= h($txn['transaction_uid']) ?></code></td>
                                        <td><?= h($txn['gateway_name'] ?? 'N/A') ?></td>
                                        <td><?= paymentMethodBadge($txn['payment_method']) ?></td>
                                        <td><?= formatCurrency($txn['amount']) ?></td>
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
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong><?= h($order['customer_name']) ?></strong></p>
                        <p class="mb-1"><a href="mailto:<?= h($order['customer_email']) ?>"><?= h($order['customer_email']) ?></a></p>
                        <p class="mb-1"><a href="tel:<?= h($order['customer_phone']) ?>"><?= h($order['customer_phone']) ?></a></p>
                        <?php if ($order['customer_address']): ?>
                        <p class="mb-0 text-muted small"><?= h($order['customer_address']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Update Status</h5></div>
                    <div class="card-body">
                        <form method="POST" action="<?= route('admin_order_update_status') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">New Status</label>
                                <select class="form-select" name="status" required>
                                    <?php
                                    $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];
                                    foreach ($statuses as $status): ?>
                                    <option value="<?= h($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Update Status</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
