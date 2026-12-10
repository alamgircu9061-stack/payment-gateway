<?php
/**
 * Admin Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

$service = new TransactionService();
$stats = $service->getTransactionStats();
$revenueDaily = $service->getRevenueReport('daily', date('Y-m-01'), date('Y-m-d'));
$revenueMonthly = $service->getRevenueReport('monthly', date('Y-01-01'), date('Y-m-d'));

$recentTransactions = db()->fetchAll("
    SELECT t.*, o.order_uid, pg.name as gateway_name
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    LEFT JOIN payment_gateways pg ON t.gateway_id = pg.id
    ORDER BY t.created_at DESC
    LIMIT 10
");

$pendingCount = db()->fetchColumn("SELECT COUNT(*) FROM transactions WHERE status = 'pending'");
$failedCount = db()->fetchColumn("SELECT COUNT(*) FROM transactions WHERE status = 'failed'");

$pageTitle = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> - <?= h(config('site_name', APP_NAME)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.css" rel="stylesheet">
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
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_transactions') ?>"><i class="bi bi-credit-card me-1"></i>Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_orders') ?>"><i class="bi bi-bag me-1"></i>Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_customers') ?>"><i class="bi bi-people me-1"></i>Customers</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_gateways') ?>"><i class="bi bi-plug me-1"></i>Gateways</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_refunds') ?>"><i class="bi bi-arrow-return-left me-1"></i>Refunds</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_settings') ?>"><i class="bi bi-gear me-1"></i>Settings</a></li>
                </ul>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3 text-light">
                        <i class="bi bi-person-circle me-1"></i><?= h(auth_user()['name'] ?? '') ?>
                    </span>
                    <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-0"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
                <p class="text-muted">Overview of payment gateway activity</p>
            </div>
        </div>

        <?php if (flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= h(flash('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100 border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Total Transactions</p>
                                <h2 class="mb-0 text-primary"><?= nf($stats['total_transactions']) ?></h2>
                            </div>
                            <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                <i class="bi bi-credit-card fs-2"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100 border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Successful</p>
                                <h2 class="mb-0 text-success"><?= nf($stats['by_status']['success']['count'] ?? 0) ?></h2>
                            </div>
                            <div class="stats-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                <i class="bi bi-check-circle fs-2"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100 border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Pending</p>
                                <h2 class="mb-0 text-warning"><?= nf($pendingCount) ?></h2>
                            </div>
                            <div class="stats-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                <i class="bi bi-hourglass fs-2"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card stats-card h-100 border-danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1 small">Failed</p>
                                <h2 class="mb-0 text-danger"><?= nf($failedCount) ?></h2>
                            </div>
                            <div class="stats-icon bg-danger bg-opacity-10 text-danger rounded-circle p-3">
                                <i class="bi bi-x-circle fs-2"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Revenue (Last 30 Days)</h5>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary active" data-period="daily">Daily</button>
                            <button type="button" class="btn btn-outline-secondary" data-period="monthly">Monthly</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart" height="300"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Transactions by Status</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="statusChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Transactions</h5>
                        <a href="<?= route('admin_transactions') ?>" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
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
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTransactions as $txn): ?>
                                    <tr>
                                        <td><code><?= h($txn['transaction_uid']) ?></code></td>
                                        <td><?= h($txn['order_uid'] ?? 'N/A') ?></td>
                                        <td><?= h($txn['customer_name']) ?></td>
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
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Quick Stats</h5></div>
                    <div class="card-body">
                        <div class="row g-3 text-center">
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="text-primary"><?= formatCurrency($stats['total_revenue']) ?></h3>
                                    <small class="text-muted">Total Revenue</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="text-success"><?= nf($stats['by_status']['success']['count'] ?? 0) ?></h3>
                                    <small class="text-muted">Successful</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="text-info"><?= nf($stats['by_status']['refunded']['count'] ?? 0) ?></h3>
                                    <small class="text-muted">Refunded</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="text-warning"><?= nf($stats['by_status']['processing']['count'] ?? 0) ?></h3>
                                    <small class="text-muted">Processing</small>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <h6>Top Payment Methods</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <tbody>
                                    <?php
                                    $methodStats = db()->fetchAll("
                                        SELECT payment_method, COUNT(*) as count, SUM(amount) as total
                                        FROM transactions
                                        WHERE status = 'success'
                                        GROUP BY payment_method
                                        ORDER BY count DESC
                                        LIMIT 5
                                    ");
                                    foreach ($methodStats as $ms): ?>
                                    <tr>
                                        <td><?= paymentMethodBadge($ms['payment_method']) ?></td>
                                        <td class="text-end"><?= nf($ms['count']) ?></td>
                                        <td class="text-end"><?= formatCurrency($ms['total']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        // Revenue Chart
        const dailyData = <?= json_encode($revenueDaily) ?>;
        const monthlyData = <?= json_encode($revenueMonthly) ?>;

        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        let revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: dailyData.map(d => d.period),
                datasets: [{
                    label: 'Revenue (BDT)',
                    data: dailyData.map(d => parseFloat(d.revenue || 0)),
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => '৳' + v.toLocaleString() } }
                }
            }
        });

        document.querySelectorAll('[data-period]').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('[data-period]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const period = this.dataset.period;
                const data = period === 'daily' ? dailyData : monthlyData;

                revenueChart.data.labels = data.map(d => d.period);
                revenueChart.data.datasets[0].data = data.map(d => parseFloat(d.revenue || 0));
                revenueChart.update();
            });
        });

        // Status Chart
        const statusData = <?= json_encode($stats['by_status']) ?>;
        const statusLabels = Object.keys(statusData);
        const statusCounts = Object.values(statusData).map(s => s.count);
        const statusColors = {
            success: '#198754', completed: '#198754',
            pending: '#ffc107', processing: '#0dcaf0',
            failed: '#dc3545', cancelled: '#6c757d',
            refunded: '#0d6efd', partially_refunded: '#0d6efd',
            initiated: '#6c757d'
        };

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels.map(s => s.replace('_', ' ')),
                datasets: [{
                    data: statusCounts,
                    backgroundColor: statusLabels.map(s => statusColors[s] || '#6c757d'),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    </script>
</body>
</html>