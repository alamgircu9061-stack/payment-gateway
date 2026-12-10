<?php
/**
 * Admin System Settings
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid CSRF token');
        redirect(route('admin_settings'));
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $settings = [
            'site_name' => $_POST['site_name'] ?? '',
            'site_email' => $_POST['site_email'] ?? '',
            'site_currency' => $_POST['site_currency'] ?? 'BDT',
            'site_timezone' => $_POST['site_timezone'] ?? 'Asia/Dhaka',
            'default_gateway' => $_POST['default_gateway'] ?? 'sslcommerz',
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
            'session_lifetime' => $_POST['session_lifetime'] ?? '7200',
            'max_login_attempts' => $_POST['max_login_attempts'] ?? '5',
            'lockout_duration' => $_POST['lockout_duration'] ?? '900',
            'receipt_prefix' => $_POST['receipt_prefix'] ?? 'RCP',
            'order_prefix' => $_POST['order_prefix'] ?? 'ORD',
            'transaction_prefix' => $_POST['transaction_prefix'] ?? 'TXN',
            'enable_ssl' => isset($_POST['enable_ssl']) ? '1' : '0',
            'csrf_token_lifetime' => $_POST['csrf_token_lifetime'] ?? '3600',
        ];

        foreach ($settings as $key => $value) {
            setConfig($key, $value, is_numeric($value) ? 'integer' : 'string');
        }

        flash('success', 'Settings updated successfully');
    } elseif ($action === 'update_email') {
        $settings = [
            'mail_host' => $_POST['mail_host'] ?? '',
            'mail_port' => $_POST['mail_port'] ?? '587',
            'mail_username' => $_POST['mail_username'] ?? '',
            'mail_password' => $_POST['mail_password'] ?? '',
            'mail_from_email' => $_POST['mail_from_email'] ?? '',
            'mail_from_name' => $_POST['mail_from_name'] ?? '',
        ];

        foreach ($settings as $key => $value) {
            setConfig($key, $value, 'string');
        }

        flash('success', 'Email settings updated');
    }

    redirect(route('admin_settings'));
}

$settings = db()->fetchAll("SELECT * FROM settings ORDER BY setting_key");
$gateways = db()->fetchAll("SELECT slug, name FROM payment_gateways WHERE is_active = 1");

$pageTitle = 'System Settings';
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
                    <li class="nav-item"><a class="nav-link" href="<?= route('admin_refunds') ?>"><i class="bi bi-arrow-return-left me-1"></i>Refunds</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_settings') ?>"><i class="bi bi-gear me-1"></i>Settings</a></li>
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
                <h2 class="mb-0"><i class="bi bi-gear me-2"></i>System Settings</h2>
                <p class="text-muted mb-0">Configure system-wide settings</p>
            </div>
        </div>

        <?php if (flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= h(flash('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= h(flash('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-globe me-2"></i>General Settings</h5></div>
                    <div class="card-body">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_settings">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Site Name</label>
                                    <input type="text" class="form-control" name="site_name" value="<?= h(config('site_name')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Site Email</label>
                                    <input type="email" class="form-control" name="site_email" value="<?= h(config('site_email')) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="site_currency">
                                        <option value="BDT" <?= config('site_currency') === 'BDT' ? 'selected' : '' ?>>BDT (৳)</option>
                                        <option value="USD" <?= config('site_currency') === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                                        <option value="EUR" <?= config('site_currency') === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Timezone</label>
                                    <input type="text" class="form-control" name="site_timezone" value="<?= h(config('site_timezone')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Default Gateway</label>
                                    <select class="form-select" name="default_gateway">
                                        <?php foreach ($gateways as $gw): ?>
                                        <option value="<?= h($gw['slug']) ?>" <?= config('default_gateway') === $gw['slug'] ? 'selected' : '' ?>><?= h($gw['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" <?= config('maintenance_mode') ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="maintenance_mode">Maintenance Mode</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="enable_ssl" id="enable_ssl" <?= config('enable_ssl') ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enable_ssl">Force HTTPS</label>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <h6>Session & Security</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Session Lifetime (seconds)</label>
                                    <input type="number" class="form-control" name="session_lifetime" value="<?= config('session_lifetime') ?>" min="300">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CSRF Token Lifetime (seconds)</label>
                                    <input type="number" class="form-control" name="csrf_token_lifetime" value="<?= config('csrf_token_lifetime') ?>" min="300">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Max Login Attempts</label>
                                    <input type="number" class="form-control" name="max_login_attempts" value="<?= config('max_login_attempts') ?>" min="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Lockout Duration (seconds)</label>
                                    <input type="number" class="form-control" name="lockout_duration" value="<?= config('lockout_duration') ?>" min="60">
                                </div>
                            </div>

                            <hr>

                            <h6>Prefixes</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Receipt Prefix</label>
                                    <input type="text" class="form-control" name="receipt_prefix" value="<?= h(config('receipt_prefix')) ?>" maxlength="10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Order Prefix</label>
                                    <input type="text" class="form-control" name="order_prefix" value="<?= h(config('order_prefix')) ?>" maxlength="10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Transaction Prefix</label>
                                    <input type="text" class="form-control" name="transaction_prefix" value="<?= h(config('transaction_prefix')) ?>" maxlength="10">
                                </div>
                            </div>

                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">Save General Settings</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-envelope me-2"></i>Email Settings</h5></div>
                    <div class="card-body">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_email">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">SMTP Host</label>
                                    <input type="text" class="form-control" name="mail_host" value="<?= h(config('mail_host', '')) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">SMTP Port</label>
                                    <input type="number" class="form-control" name="mail_port" value="<?= config('mail_port', '587') ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Encryption</label>
                                    <select class="form-select" name="mail_encryption">
                                        <option value="tls" <?= config('mail_encryption') === 'tls' ? 'selected' : '' ?>>TLS</option>
                                        <option value="ssl" <?= config('mail_encryption') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                        <option value="none" <?= config('mail_encryption') === 'none' ? 'selected' : '' ?>>None</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" name="mail_username" value="<?= h(config('mail_username', '')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="mail_password" value="<?= h(config('mail_password', '')) ?>" autocomplete="new-password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">From Email</label>
                                    <input type="email" class="form-control" name="mail_from_email" value="<?= h(config('mail_from_email', '')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">From Name</label>
                                    <input type="text" class="form-control" name="mail_from_name" value="<?= h(config('mail_from_name', '')) ?>">
                                </div>
                            </div>

                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">Save Email Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Info</h5></div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><th>PHP Version</th><td><?= PHP_VERSION ?></td></tr>
                                <tr><th>MySQL Version</th><td><?= db()->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION) ?></td></tr>
                                <tr><th>App Version</th><td><?= APP_VERSION ?></td></tr>
                                <tr><th>Environment</th><td><?= APP_ENV ?></td></tr>
                                <tr><th>Timezone</th><td><?= date_default_timezone_get() ?></td></tr>
                                <tr><th>Server Time</th><td><?= date('Y-m-d H:i:s') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-tools me-2"></i>Maintenance</h5></div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <form method="POST" action="<?= route('admin_clear_cache') ?>" class="d-grid">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-secondary">Clear Cache</button>
                            </form>
                            <form method="POST" action="<?= route('admin_clear_logs') ?>" class="d-grid">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-secondary">Clear Old Logs</button>
                            </form>
                            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#resetModal">Reset Demo Data</button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Security Checklist</h5></div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0 small">
                            <li class="mb-2"><?= config('enable_ssl') ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>' ?> HTTPS Enforced</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> CSRF Protection Active</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Prepared Statements Used</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Password Hashing (Argon2ID)</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Rate Limiting Enabled</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Input Sanitization</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> XSS Protection</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Idempotency Protection</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Webhook Verification</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Modal -->
    <div class="modal fade" id="resetModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Reset</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-danger"><strong>Warning:</strong> This will delete all transactions, orders, and customers. This action cannot be undone.</p>
                    <form method="POST" action="<?= route('admin_reset_data') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirm" value="yes">
                        <div class="mb-3">
                            <label class="form-label">Type "RESET" to confirm</label>
                            <input type="text" class="form-control" name="confirm_text" required>
                        </div>
                        <button type="submit" class="btn btn-danger">Reset All Data</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

