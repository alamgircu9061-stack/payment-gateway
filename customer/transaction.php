<?php
/**
 * Transaction Detail Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

$transactionUid = $_GET['tid'] ?? '';

if (!$transactionUid) {
    redirect(route('payment_history'));
}

$service = new TransactionService();
$transaction = $service->getTransaction($transactionUid);

if (!$transaction || $transaction['customer_id'] !== auth_id()) {
    redirect(route('payment_history'));
}

$orderItems = db()->fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$transaction['order_id']]);
$logs = db()->fetchAll("SELECT * FROM payment_logs WHERE transaction_id = ? ORDER BY created_at DESC", [$transaction['id']]);

$pageTitle = 'Transaction Details';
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
                </ul>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= route('dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= route('payment_history') ?>">Payment History</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Transaction Details</li>
                    </ol>
                </nav>
                <h2 class="mb-0">Transaction Details</h2>
                <p class="text-muted"><?= h($transaction['transaction_uid']) ?></p>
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
                            <div class="col-md-6"><?= h($transaction['order_uid'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Gateway Transaction ID</strong></div>
                            <div class="col-md-6"><code><?= h($transaction['gateway_transaction_id'] ?? 'N/A') ?></code></div>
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
                    </div>
                </div>

                <?php if (!empty($orderItems)): ?>
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-box me-2"></i>Order Items</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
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
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer Info</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong><?= h($transaction['customer_name']) ?></strong></p>
                        <p class="mb-1 text-muted small"><?= h($transaction['customer_email']) ?></p>
                        <p class="mb-1 text-muted small"><?= h($transaction['customer_phone']) ?></p>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Actions</h5></div>
                    <div class="card-body d-grid gap-2">
                        <a href="<?= route('receipt', ['tid' => $transaction['transaction_uid']]) ?>" class="btn btn-primary">
                            <i class="bi bi-download me-1"></i>Download Receipt
                        </a>
                        <a href="<?= route('payment_history') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to History
                        </a>
                    </div>
                </div>

                <?php if (!empty($logs)): ?>
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-journal-text me-2"></i>Payment Logs</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr><th>Type</th><th>Status</th><th>Time</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?= h($log['request_type']) ?></span></td>
                                        <td>
                                            <?php if ($log['response_code'] >= 200 && $log['response_code'] < 300): ?>
                                            <span class="badge bg-success">OK</span>
                                            <?php else: ?>
                                            <span class="badge bg-danger">Error</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?= formatDate($log['created_at'], 'd M H:i:s') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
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