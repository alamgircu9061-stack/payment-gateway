<?php
/**
 * Home Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h(config('site_name', APP_NAME)) ?></title>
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
            <div class="navbar-nav ms-auto">
                <?php if (auth_check()): ?>
                <span class="navbar-text me-3">
                    <i class="bi bi-person-circle me-1"></i><?= h(auth_user()['name'] ?? '') ?>
                </span>
                <?php if (auth_is_admin()): ?>
                <a class="nav-link" href="<?= route('admin_dashboard') ?>"><i class="bi bi-shield-lock me-1"></i>Admin</a>
                <?php else: ?>
                <a class="nav-link" href="<?= route('dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                <?php endif; ?>
                <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                <?php else: ?>
                <a class="nav-link" href="<?= route('login') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
                <a class="nav-link" href="<?= route('register') ?>"><i class="bi bi-person-plus me-1"></i>Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="min-vh-100 d-flex align-items-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="text-center text-white mb-5">
                        <div class="mb-4">
                            <i class="bi bi-credit-card-2-front" style="font-size: 4rem;"></i>
                        </div>
                        <h1 class="display-3 fw-bold mb-3">Secure Online Payment Gateway</h1>
                        <p class="lead mb-4" style="max-width: 600px; margin: 0 auto;">
                            Accept payments via bKash, Nagad, Visa, Mastercard, and more. 
                            Built with SSLCOMMERZ, aamarPay, ShurjoPay, and direct MFS integrations.
                        </p>
                    </div>

                    <div class="row g-4 mb-5">
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-lg" style="background: rgba(255,255,255,0.95);">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3 text-primary">
                                        <i class="bi bi-phone" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h5 class="fw-bold">Mobile Financial Services</h5>
                                    <p class="text-muted small">bKash, Nagad, Rocket, Upay, SureCash, MCash</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-lg" style="background: rgba(255,255,255,0.95);">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3 text-success">
                                        <i class="bi bi-credit-card" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h5 class="fw-bold">Card Payments</h5>
                                    <p class="text-muted small">Visa, Mastercard, Debit & Credit Cards</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-lg" style="background: rgba(255,255,255,0.95);">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3 text-info">
                                        <i class="bi bi-bank" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h5 class="fw-bold">Online Banking</h5>
                                    <p class="text-muted small">Internet Banking via Major Banks</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-lg" style="background: rgba(255,255,255,0.95);">
                                <div class="card-body p-4">
                                    <h5 class="fw-bold mb-3"><i class="bi bi-shield-check me-2"></i>Security Features</h5>
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Server-side payment verification</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>CSRF & XSS protection</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Idempotency protection</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Webhook signature verification</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>No sensitive card data storage</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Rate limiting & audit logs</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-lg" style="background: rgba(255,255,255,0.95);">
                                <div class="card-body p-4">
                                    <h5 class="fw-bold mb-3"><i class="bi bi-graph-up me-2"></i>Admin Dashboard</h5>
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Real-time transaction monitoring</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Revenue reports & analytics</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Gateway configuration management</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Refund processing</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Export to Excel/CSV/PDF</li>
                                        <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i>Customer management</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <?php if (!auth_check()): ?>
                        <a href="<?= route('register') ?>" class="btn btn-light btn-lg px-5 me-3">
                            <i class="bi bi-person-plus me-2"></i>Get Started Free
                        </a>
                        <a href="<?= route('login') ?>" class="btn btn-outline-light btn-lg px-5">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                        <?php else: ?>
                        <?php if (auth_is_admin()): ?>
                        <a href="<?= route('admin_dashboard') ?>" class="btn btn-light btn-lg px-5 me-3">
                            <i class="bi bi-shield-lock me-2"></i>Admin Dashboard
                        </a>
                        <?php else: ?>
                        <a href="<?= route('dashboard') ?>" class="btn btn-light btn-lg px-5 me-3">
                            <i class="bi bi-speedometer2 me-2"></i>My Dashboard
                        </a>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> <?= h(config('site_name', APP_NAME)) ?>. All rights reserved.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>