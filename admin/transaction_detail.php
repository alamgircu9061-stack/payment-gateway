<?php
/**
 * Admin Transaction Detail
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect(route('admin_transactions'));
}

$transaction = db()->fetchOne("
    SELECT t.*, o.order_uid, o.status as order_status, pg.name as gateway_name, pg.slug as gateway_slug
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE t.id = ?
", [$id]);

if (!$transaction) {
    redirect(route('admin_transactions'));
}

$orderItems = db()->fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$transaction['order_id']]);
$logs = db()->fetchAll("SELECT * FROM payment_logs WHERE transaction_id = ? ORDER BY created_at DESC", [$id]);
$refunds = db()->fetchAll("SELECT * FROM refunds WHERE transaction_id = ? ORDER BY created_at DESC", [$transaction['id']]);

$pageTitle = 'Transaction Details';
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
        <?= flash_alerts() ?>
        <div class="row mb-4">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= route('admin_dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= route('admin_transactions') ?>">Transactions</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Transaction Details</li>
                    </ol>
                </nav>
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Transaction Details</h2>
                    <a href="<?= route('admin_transactions') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Transaction Information</h5>
                        <?= statusBadge($transaction['status']) ?>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Transaction ID</strong></div>
                            <div class="col-md-6"><code><?= h($transaction['transaction_uid']) ?></code></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Order ID</strong></div>
                            <div class="col-md-6"><a href="<?= route('admin_order_detail', ['id' => $transaction['order_id']]) ?>"><?= h($transaction['order_uid'] ?? 'N/A') ?></a></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway Transaction ID</strong></div>
                            <div class="col-md-6"><code><?= h($transaction['gateway_transaction_id'] ?? 'N/A') ?></code></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway</strong></div>
                            <div class="col-md-6"><?= h($transaction['gateway_name'] ?? 'N/A') ?> (<code><?= h($transaction['gateway_slug'] ?? 'N/A') ?></code>)</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Payment Method</strong></div>
                            <div class="col-md-6"><?= paymentMethodBadge($transaction['payment_method']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Amount</strong></div>
                            <div class="col-md-6 text-primary fw-bold fs-5"><?= formatCurrency($transaction['amount']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Currency</strong></div>
                            <div class="col-md-6"><?= h($transaction['currency']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Status</strong></div>
                            <div class="col-md-6"><?= statusBadge($transaction['status']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway Status</strong></div>
                            <div class="col-md-6"><?= h($transaction['gateway_status'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Idempotency Key</strong></div>
                            <div class="col-md-6"><code><?= h($transaction['idempotency_key'] ?? 'N/A') ?></code></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Created At</strong></div>
                            <div class="col-md-6"><?= formatDate($transaction['created_at']) ?></div>
                        </div>
                        <?php if ($transaction['paid_at']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Paid At</strong></div>
                            <div class="col-md-6"><?= formatDate($transaction['paid_at']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($transaction['failed_at']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Failed At</strong></div>
                            <div class="col-md-6 text-danger"><?= formatDate($transaction['failed_at']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($transaction['refunded_at']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Refunded At</strong></div>
                            <div class="col-md-6"><?= formatDate($transaction['refunded_at']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer Information</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Name:</strong> <?= h($transaction['customer_name']) ?></p>
                                <p class="mb-1"><strong>Email:</strong> <?= h($transaction['customer_email']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Phone:</strong> <?= h($transaction['customer_phone']) ?></p>
                                <p class="mb-1"><strong>IP Address:</strong> <code><?= h($transaction['ip_address'] ?? 'N/A') ?></code></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($orderItems)): ?>
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-box me-2"></i>Order Items</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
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
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-arrow-return-left me-2"></i>Refunds</h5></div>
                    <div class="card-body">
                        <?php if (empty($refunds)): ?>
                        <p class="text-muted mb-0">No refunds for this transaction</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-light"><tr><th>Refund ID</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php foreach ($refunds as $refund): ?>
                                    <tr>
                                        <td><code><?= h($refund['refund_uid']) ?></code></td>
                                        <td><?= formatCurrency($refund['amount']) ?></td>
                                        <td><?= statusBadge($refund['status']) ?></td>
                                        <td><?= formatDate($refund['created_at'], 'd M Y') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                        <?php
                        $committedRefund = 0.0;
                        foreach ($refunds as $rf) {
                            if (in_array($rf['status'], ['requested', 'approved', 'processing', 'completed'], true)) {
                                $committedRefund += (float)$rf['amount'];
                            }
                        }
                        $refundable = round((float)$transaction['amount'] - $committedRefund, 2);
                        ?>
                        <?php if (in_array($transaction['status'], ['success', 'partially_refunded'], true) && $refundable > 0): ?>
                        <form method="POST" action="<?= route('admin_refund_create') ?>" class="mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="transaction_id" value="<?= (int)$transaction['id'] ?>">
                            <div class="mb-2">
                                <label class="form-label">Refund Amount (max <?= formatCurrency($refundable) ?>)</label>
                                <input type="number" class="form-control" name="amount" step="0.01" min="0.01" max="<?= $refundable ?>" value="<?= $refundable ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Reason</label>
                                <textarea class="form-control" name="reason" rows="2" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-warning w-100"><i class="bi bi-arrow-return-left me-1"></i>Initiate Refund</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-journal-text me-2"></i>Payment Logs</h5></div>
                    <div class="card-body p-0">
                        <?php if (empty($logs)): ?>
                        <div class="text-center py-3 text-muted">No logs available</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-light"><tr><th>Type</th><th>Status</th><th>Time</th></tr></thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?= h($log['request_type']) ?></span></td>
                                        <td>
                                            <?php if ($log['response_code'] >= 200 && $log['response_code'] < 300): ?>
                                            <span class="badge bg-success"><?= $log['response_code'] ?></span>
                                            <?php else: ?>
                                            <span class="badge bg-danger"><?= $log['response_code'] ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?= formatDate($log['created_at'], 'd M H:i:s') ?></td>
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
