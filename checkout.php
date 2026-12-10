<?php
/**
 * Checkout Page
 * Displays payment method selection and initiates payment
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

auth_require_auth();

$orderId = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);

if (!$orderId) {
    redirect(route('home'));
}

$service = new TransactionService();
$order = db()->fetchOne("SELECT * FROM orders WHERE id = ? AND customer_id = ?", [$orderId, auth_id()]);

if (!$order) {
    redirect(route('home'));
}

if ($order['status'] !== 'pending') {
    flash('error', 'This order cannot be paid');
    redirect(route('dashboard'));
}

$gateways = GatewayFactory::getActiveGateways();
$methods = GatewayFactory::getAllMethods();

if (empty($gateways)) {
    flash('error', 'No payment gateways available');
    redirect(route('dashboard'));
}

$csrfToken = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid CSRF token');
        redirect(route('checkout', ['order_id' => $orderId]));
    }

    $gatewaySlug = $_POST['gateway'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? '';

    if (!$gatewaySlug || !isset($gateways[$gatewaySlug])) {
        flash('error', 'Invalid payment gateway');
        redirect(route('checkout', ['order_id' => $orderId]));
    }

    $idempotencyKey = security_generate_idempotency_key();
    Session::set('idempotency_key_' . $orderId, $idempotencyKey);

    $response = $service->initiatePayment([
        'order_id' => $orderId,
        'gateway' => $gatewaySlug,
        'payment_method' => $paymentMethod,
        'idempotency_key' => $idempotencyKey,
        'cus_city' => $_POST['city'] ?? 'Dhaka',
        'cus_postcode' => $_POST['postcode'] ?? '1000',
        'cus_country' => $_POST['country'] ?? 'Bangladesh',
        'product_name' => 'Order #' . $order['order_uid'],
    ]);

    if ($response->success && $response->redirectUrl) {
        header('Location: ' . $response->redirectUrl);
        exit;
    }

    flash('error', $response->message);
    redirect(route('checkout', ['order_id' => $orderId]));
}

$pageTitle = 'Checkout - Order #' . $order['order_uid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/checkout.css') ?>" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?= route('home') ?>">
                <i class="bi bi-credit-card-2-front me-2"></i><?= h(config('site_name', APP_NAME)) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="bi bi-person-circle me-1"></i><?= h(auth_user()['name'] ?? '') ?>
                </span>
                <a class="nav-link" href="<?= route('logout') ?>">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h4 class="mb-0"><i class="bi bi-receipt me-2"></i>Order Summary</h4>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-6"><strong>Order ID:</strong></div>
                            <div class="col-6"><?= h($order['order_uid']) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Date:</strong></div>
                            <div class="col-6"><?= formatDate($order['created_at']) ?></div>
                        </div>
                        <hr>
                        <div class="row mb-2">
                            <div class="col-6">Subtotal</div>
                            <div class="col-6 text-end"><?= formatCurrency($order['subtotal']) ?></div>
                        </div>
                        <?php if ($order['tax_amount'] > 0): ?>
                        <div class="row mb-2">
                            <div class="col-6">Tax</div>
                            <div class="col-6 text-end"><?= formatCurrency($order['tax_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['shipping_amount'] > 0): ?>
                        <div class="row mb-2">
                            <div class="col-6">Shipping</div>
                            <div class="col-6 text-end"><?= formatCurrency($order['shipping_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="row mb-2 text-success">
                            <div class="col-6">Discount</div>
                            <div class="col-6 text-end">-<?= formatCurrency($order['discount_amount']) ?></div>
                        </div>
                        <?php endif; ?>
                        <hr>
                        <div class="row mb-0 fw-bold fs-5">
                            <div class="col-6">Total</div>
                            <div class="col-6 text-end text-primary"><?= formatCurrency($order['total_amount']) ?></div>
                        </div>
                    </div>
                </div>

                <?php if (flash('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= h(flash('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <form method="POST" id="checkoutForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">

                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h4 class="mb-0"><i class="bi bi-credit-card me-2"></i>Select Payment Method</h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3" id="paymentMethods">
                                <?php foreach ($methods as $methodCode => $method): ?>
                                <?php if (!isset($gateways[$method['gateway']])) continue; ?>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="payment-method-card border rounded p-3 h-100" data-gateway="<?= h($method['gateway']) ?>" data-method="<?= h($methodCode) ?>">
                                        <input type="radio" class="d-none" name="gateway" value="<?= h($method['gateway']) ?>" id="gateway_<?= h($method['gateway']) ?>">
                                        <input type="radio" class="d-none" name="payment_method" value="<?= h($methodCode) ?>" id="method_<?= h($methodCode) ?>">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="payment-method-logo bg-light rounded p-2 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                                <?php if ($method['logo']): ?>
                                                    <img src="<?= h($method['logo']) ?>" alt="<?= h($method['name']) ?>" style="max-width: 100%; max-height: 100%;">
                                                <?php else: ?>
                                                    <i class="bi bi-credit-card fs-2 text-muted"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1"><?= h($method['name']) ?></h6>
                                                <small class="text-muted"><?= h($method['gateway_name']) ?></small>
                                            </div>
                                        </div>
                                        <div class="form-check mt-3">
                                            <input class="form-check-input" type="radio" name="selected_method" value="<?= h($method['gateway']) . '|' . h($methodCode) ?>" id="select_<?= h($method['gateway']) ?>_<?= h($methodCode) ?>">
                                            <label class="form-check-label w-100" for="select_<?= h($method['gateway']) ?>_<?= h($methodCode) ?>">
                                                Select this method
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (empty($methods)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-exclamation-triangle fs-1"></i>
                                <p class="mt-2">No payment methods available</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h4 class="mb-0"><i class="bi bi-person-lines-fill me-2"></i>Billing Information</h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">City</label>
                                    <input type="text" class="form-control" name="city" value="Dhaka" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Postcode</label>
                                    <input type="text" class="form-control" name="postcode" value="1000" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Country</label>
                                    <select class="form-select" name="country" required>
                                        <option value="Bangladesh" selected>Bangladesh</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= route('dashboard') ?>" class="btn btn-secondary me-md-2">
                            <i class="bi bi-arrow-left me-1"></i>Back
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg px-5" id="payBtn" disabled>
                            <i class="bi bi-lock-fill me-2"></i>Pay <?= formatCurrency($order['total_amount']) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="bg-light py-4 mt-5">
        <div class="container text-center text-muted">
            <small>&copy; <?= date('Y') ?> <?= h(config('site_name', APP_NAME)) ?>. All rights reserved.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const methodCards = document.querySelectorAll('.payment-method-card');
            const radioInputs = document.querySelectorAll('input[name="selected_method"]');
            const payBtn = document.getElementById('payBtn');
            const gatewayInputs = document.querySelectorAll('input[name="gateway"]');
            const methodInputs = document.querySelectorAll('input[name="payment_method"]');

            methodCards.forEach(card => {
                card.addEventListener('click', function() {
                    const gateway = this.dataset.gateway;
                    const method = this.dataset.method;

                    methodCards.forEach(c => c.classList.remove('selected', 'border-primary', 'bg-light'));
                    this.classList.add('selected', 'border-primary', 'bg-light');

                    document.getElementById('select_' + gateway + '_' + method).checked = true;
                    document.getElementById('gateway_' + gateway).checked = true;
                    document.getElementById('method_' + method).checked = true;

                    payBtn.disabled = false;
                });
            });

            radioInputs.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.checked) {
                        const [gateway, method] = this.value.split('|');
                        document.getElementById('gateway_' + gateway).checked = true;
                        document.getElementById('method_' + method).checked = true;

                        methodCards.forEach(c => c.classList.remove('selected', 'border-primary', 'bg-light'));
                        document.querySelector('[data-gateway="' + gateway + '"][data-method="' + method + '"]')?.classList.add('selected', 'border-primary', 'bg-light');

                        payBtn.disabled = false;
                    }
                });
            });
        });
    </script>

    <style>
        .payment-method-card {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .payment-method-card:hover {
            border-color: #0d6efd !important;
            background-color: #f8f9fa !important;
        }
        .payment-method-card.selected {
            border-color: #0d6efd !important;
            background-color: #e7f1ff !important;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .payment-method-logo {
            background: #f8f9fa;
        }
    </style>
</body>
</html>