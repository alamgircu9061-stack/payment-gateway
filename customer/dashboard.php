<?php
/**
 * Customer Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

$user = auth_user();
$service = new TransactionService();
$transactions = $service->getTransactionsByCustomer((int)$user['id'], 10);
$stats = $service->getTransactionStats();

$pageTitle = 'Dashboard';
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
                    <li class="nav-item"><a class="nav-link active" href="<?= route('dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('payment_history') ?>"><i class="bi bi-clock-history me-1"></i>Payment History</a></li>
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
        <?= flash_alerts() ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h2 class="mb-0">Welcome, <?= h($user['name']) ?></h2>
                        <p class="text-muted mb-0">Manage your payments and view transaction history</p>
                    </div>
                    <a href="<?= route('new_payment') ?>" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Payment</a>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Total Payments</p>
                                <h3 class="mb-0"><?= $stats['total_transactions'] ?></h3>
                            </div>
                            <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                <i class="bi bi-credit-card fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Successful</p>
                                <h3 class="mb-0 text-success"><?= $stats['by_status']['success']['count'] ?? 0 ?></h3>
                            </div>
                            <div class="stats-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                <i class="bi bi-check-circle fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Pending</p>
                                <h3 class="mb-0 text-warning"><?= $stats['by_status']['pending']['count'] ?? 0 ?></h3>
                            </div>
                            <div class="stats-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                <i class="bi bi-hourglass fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Total Spent</p>
                                <h3 class="mb-0"><?= formatCurrency($stats['total_revenue']) ?></h3>
                            </div>
                            <div class="stats-icon bg-info bg-opacity-10 text-info rounded-circle p-3">
                                <i class="bi bi-currency-exchange fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Transactions</h5>
                        <a href="<?= route('payment_history') ?>" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($transactions)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-receipt fs-1 text-muted"></i>
                            <p class="mt-2 text-muted">No transactions yet</p>
                            <a href="<?= route('home') ?>" class="btn btn-primary mt-2">Start Shopping</a>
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
                                        <td><?= formatDate($txn['created_at'], 'd M Y') ?></td>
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
                        <?php endif; ?>
                    </div>
                </div>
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