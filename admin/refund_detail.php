<?php
/**
 * Admin Refund Detail
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect(route('admin_refunds'));
}

$refund = db()->fetchOne("
    SELECT r.*, t.transaction_uid, t.amount as txn_amount, t.payment_method, t.gateway_id,
           o.order_uid, pg.name as gateway_name, pg.slug as gateway_slug
    FROM refunds r
    LEFT JOIN transactions t ON r.transaction_id = t.id
    LEFT JOIN orders o ON r.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    WHERE r.id = ?
", [$id]);

if (!$refund) {
    redirect(route('admin_refunds'));
}

$pageTitle = 'Refund Details';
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
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= route('admin_dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= route('admin_refunds') ?>">Refunds</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Refund Details</li>
                    </ol>
                </nav>
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Refund Details</h2>
                    <a href="<?= route('admin_refunds') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Refund Information</h5>
                        <?= statusBadge($refund['status']) ?>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Refund ID</strong></div>
                            <div class="col-md-6"><code><?= h($refund['refund_uid']) ?></code></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Transaction ID</strong></div>
                            <div class="col-md-6"><a href="<?= route('admin_transaction_detail', ['id' => $refund['transaction_id']]) ?>"><code><?= h($refund['transaction_uid'] ?? 'N/A') ?></code></a></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Order ID</strong></div>
                            <div class="col-md-6"><a href="<?= route('admin_order_detail', ['id' => $refund['order_id']]) ?>"><?= h($refund['order_uid'] ?? 'N/A') ?></a></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway</strong></div>
                            <div class="col-md-6"><?= h($refund['gateway_name'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Payment Method</strong></div>
                            <div class="col-md-6"><?= paymentMethodBadge($refund['payment_method']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Original Amount</strong></div>
                            <div class="col-md-6"><?= formatCurrency($refund['txn_amount'] ?? 0) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Refund Amount</strong></div>
                            <div class="col-md-6 text-primary fw-bold fs-5"><?= formatCurrency($refund['amount']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Currency</strong></div>
                            <div class="col-md-6"><?= h($refund['currency']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Reason</strong></div>
                            <div class="col-md-6"><?= h($refund['reason']) ?></div>
                        </div>
                        <?php if ($refund['reason_code']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Reason Code</strong></div>
                            <div class="col-md-6"><?= h($refund['reason_code']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($refund['gateway_refund_id']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway Refund ID</strong></div>
                            <div class="col-md-6"><code><?= h($refund['gateway_refund_id']) ?></code></div>
                        </div>
                        <?php endif; ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Requested At</strong></div>
                            <div class="col-md-6"><?= formatDate($refund['created_at']) ?></div>
                        </div>
                        <?php if ($refund['processed_at']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Processed At</strong></div>
                            <div class="col-md-6"><?= formatDate($refund['processed_at']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($refund['completed_at']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Completed At</strong></div>
                            <div class="col-md-6"><?= formatDate($refund['completed_at']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($refund['gateway_response']): ?>
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-code me-2"></i>Gateway Response</h5></div>
                    <div class="card-body">
                        <pre class="mb-0 small"><?= h(json_encode(json_decode($refund['gateway_response'], true), JSON_PRETTY_PRINT)) ?></pre>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Name:</strong> (from transaction)</p>
                        <p class="mb-1"><strong>Email:</strong> (from transaction)</p>
                    </div>
                </div>

                <?php if ($refund['status'] === 'requested'): ?>
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-play-circle me-2"></i>Actions</h5></div>
                    <div class="card-body">
                        <form method="POST" action="<?= route('admin_refund_process') ?>" onsubmit="return confirm('Send this refund to the payment gateway now?')" class="mb-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="refund_id" value="<?= (int)$refund['id'] ?>">
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-play me-1"></i>Process Refund
                            </button>
                        </form>
                        <form method="POST" action="<?= route('admin_refund_reject') ?>" onsubmit="return confirm('Reject this refund?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="refund_id" value="<?= $refund['id'] ?>">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-x-circle me-1"></i>Reject Refund
                            </button>
                        </form>
                    </div>
                </div>
                <?php elseif ($refund['status'] === 'processing'): ?>
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-hourglass me-2"></i>Status</h5></div>
                    <div class="card-body">
                        <p class="text-muted mb-0">Refund is being processed by the payment gateway. Check back later for completion status.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
