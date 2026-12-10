<?php
/**
 * Admin Payment Gateways Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid CSRF token');
        redirect(route('admin_gateways'));
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            // Only overwrite the settings that were actually submitted; keep everything else
            // (and keep a stored secret when its field is left empty).
            $existing = db()->fetchOne("SELECT config FROM payment_gateways WHERE id = ?", [$id]);
            $newConfig = json_decode($existing['config'] ?? '{}', true) ?: [];
            $configKeys = ['store_id', 'store_password', 'signature_key', 'username', 'password', 'prefix', 'app_key',
                'app_secret', 'merchant_id', 'merchant_private_key', 'nagad_public_key', 'sandbox_url', 'live_url', 'validation_url'];
            foreach ($configKeys as $key) {
                if (array_key_exists($key, $_POST)) {
                    $value = trim((string)$_POST[$key]);
                    $isSecret = (bool)preg_match('/password|secret|private_key|signature/', $key);
                    if ($value === '' && $isSecret && !empty($newConfig[$key])) {
                        continue;
                    }
                    $newConfig[$key] = $value;
                }
            }

            db()->update('payment_gateways', [
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'is_sandbox' => isset($_POST['is_sandbox']) ? 1 : 0,
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'config' => json_encode($newConfig),
            ], 'id = ?', [$id]);

            GatewayFactory::clearCache();
            flash('success', 'Gateway updated successfully');
        }
    }

    redirect(route('admin_gateways'));
}

$gateways = db()->fetchAll("SELECT * FROM payment_gateways ORDER BY sort_order");

$pageTitle = 'Payment Gateways';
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
                    <li class="nav-item"><a class="nav-link active" href="<?= route('admin_gateways') ?>"><i class="bi bi-plug me-1"></i>Gateways</a></li>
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
                <h2 class="mb-0"><i class="bi bi-plug me-2"></i>Payment Gateways</h2>
                <p class="text-muted mb-0">Configure and manage payment gateway integrations</p>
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
            <?php foreach ($gateways as $gateway): ?>
            <?php $config = json_decode($gateway['config'] ?? '{}', true) ?? []; ?>
            <div class="col-12 col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?php if ($gateway['logo']): ?>
                            <img src="<?= asset('images/gateways/' . $gateway['logo']) ?>" alt="" style="height: 30px;" class="me-2">
                            <?php endif; ?>
                            <?= h($gateway['name']) ?>
                        </h5>
                        <div class="d-flex gap-2">
                            <span class="badge bg-<?= $gateway['is_active'] ? 'success' : 'secondary' ?>">
                                <?= $gateway['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                            <span class="badge bg-<?= $gateway['is_sandbox'] ? 'warning text-dark' : 'info' ?>">
                                <?= $gateway['is_sandbox'] ? 'Sandbox' : 'Live' ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $gateway['id'] ?>">

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="active_<?= $gateway['id'] ?>" <?= $gateway['is_active'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="active_<?= $gateway['id'] ?>">Active</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_sandbox" id="sandbox_<?= $gateway['id'] ?>" <?= $gateway['is_sandbox'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="sandbox_<?= $gateway['id'] ?>">Sandbox Mode</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sort Order</label>
                                    <input type="number" class="form-control" name="sort_order" value="<?= $gateway['sort_order'] ?>">
                                </div>
                            </div>

                            <hr>

                            <?php if ($gateway['slug'] === 'sslcommerz'): ?>
                            <h6>SSLCOMMERZ Configuration</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Store ID</label>
                                    <input type="text" class="form-control" name="store_id" value="<?= h($config['store_id'] ?? '') ?>" placeholder="Your SSLCOMMERZ Store ID">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Store Password</label>
                                    <input type="password" class="form-control" name="store_password" value="<?= h($config['store_password'] ?? '') ?>" placeholder="Your SSLCOMMERZ Store Password">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sandbox URL</label>
                                    <input type="url" class="form-control" name="sandbox_url" value="<?= h($config['sandbox_url'] ?? 'https://sandbox.sslcommerz.com') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Live URL</label>
                                    <input type="url" class="form-control" name="live_url" value="<?= h($config['live_url'] ?? 'https://securepay.sslcommerz.com') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Validation URL</label>
                                    <input type="url" class="form-control" name="validation_url" value="<?= h($config['validation_url'] ?? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php') ?>">
                                </div>
                            </div>
                            <?php elseif ($gateway['slug'] === 'aamarpay'): ?>
                            <h6>aamarPay Configuration</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Store ID</label>
                                    <input type="text" class="form-control" name="store_id" value="<?= h($config['store_id'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Signature Key</label>
                                    <input type="text" class="form-control" name="signature_key" value="<?= h($config['signature_key'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sandbox URL</label>
                                    <input type="url" class="form-control" name="sandbox_url" value="<?= h($config['sandbox_url'] ?? 'https://sandbox.aamarpay.com') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Live URL</label>
                                    <input type="url" class="form-control" name="live_url" value="<?= h($config['live_url'] ?? 'https://www.aamarpay.com') ?>">
                                </div>
                            </div>
                            <?php elseif ($gateway['slug'] === 'shurjopay'): ?>
                            <h6>ShurjoPay Configuration</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" name="username" value="<?= h($config['username'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" value="<?= h($config['password'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Prefix</label>
                                    <input type="text" class="form-control" name="prefix" value="<?= h($config['prefix'] ?? 'SP') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sandbox URL</label>
                                    <input type="url" class="form-control" name="sandbox_url" value="<?= h($config['sandbox_url'] ?? 'https://sandbox.shurjopay.com.bd') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Live URL</label>
                                    <input type="url" class="form-control" name="live_url" value="<?= h($config['live_url'] ?? 'https://shurjopay.com.bd') ?>">
                                </div>
                            </div>
                            <?php elseif ($gateway['slug'] === 'bkash'): ?>
                            <h6>bKash Direct Configuration</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">App Key</label>
                                    <input type="text" class="form-control" name="app_key" value="<?= h($config['app_key'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">App Secret</label>
                                    <input type="password" class="form-control" name="app_secret" value="<?= h($config['app_secret'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" name="username" value="<?= h($config['username'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" value="<?= h($config['password'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sandbox URL</label>
                                    <input type="url" class="form-control" name="sandbox_url" value="<?= h($config['sandbox_url'] ?? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Live URL</label>
                                    <input type="url" class="form-control" name="live_url" value="<?= h($config['live_url'] ?? 'https://tokenized.pay.bka.sh/v1.2.0-beta') ?>">
                                </div>
                            </div>
                            <?php elseif ($gateway['slug'] === 'nagad'): ?>
                            <h6>Nagad Direct Configuration</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Merchant ID</label>
                                    <input type="text" class="form-control" name="merchant_id" value="<?= h($config['merchant_id'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Merchant Private Key</label>
                                    <textarea class="form-control" name="merchant_private_key" rows="4"><?= h($config['merchant_private_key'] ?? '') ?></textarea>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Nagad Public Key</label>
                                    <textarea class="form-control" name="nagad_public_key" rows="4"><?= h($config['nagad_public_key'] ?? '') ?></textarea>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Sandbox URL</label>
                                    <input type="url" class="form-control" name="sandbox_url" value="<?= h($config['sandbox_url'] ?? 'https://sandbox.mynagad.com:10081') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Live URL</label>
                                    <input type="url" class="form-control" name="live_url" value="<?= h($config['live_url'] ?? 'https://api.mynagad.com:10081') ?>">
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">Save Configuration</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

