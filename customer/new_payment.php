<?php
/**
 * New Payment
 * Lets a logged-in customer create an order for a custom amount and continue to checkout.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

if (auth_is_admin()) {
    redirect(route('admin_dashboard'));
}

const NEW_PAYMENT_MIN = 10.00;
const NEW_PAYMENT_MAX = 500000.00;

$customer = db()->fetchOne("SELECT * FROM customers WHERE id = ? AND status = 'active'", [auth_id()]);
if (!$customer) {
    auth_logout();
    redirect(route('login'));
}

$errors = [];
$amount = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $amount = trim((string)($_POST['amount'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $amount)) {
            $errors[] = 'Enter a valid amount (for example 500 or 499.50)';
        } elseif ((float)$amount < NEW_PAYMENT_MIN || (float)$amount > NEW_PAYMENT_MAX) {
            $errors[] = 'Amount must be between ' . formatCurrency(NEW_PAYMENT_MIN) . ' and ' . formatCurrency(NEW_PAYMENT_MAX);
        }

        if ($description === '') {
            $errors[] = 'Please describe what this payment is for';
        } elseif (mb_strlen($description) > 200) {
            $errors[] = 'Description must be 200 characters or fewer';
        }

        if (empty($errors)) {
            $total = round((float)$amount, 2);
            $order = (new TransactionService())->createOrder([
                'customer_id' => (int)$customer['id'],
                'customer_name' => trim($customer['first_name'] . ' ' . $customer['last_name']),
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'customer_address' => (string)($customer['address'] ?? ''),
                'subtotal' => $total,
                'total_amount' => $total,
                'notes' => $description,
                'items' => [[
                    'name' => mb_substr($description, 0, 200),
                    'description' => $description,
                    'quantity' => 1,
                    'unit_price' => $total,
                ]],
            ]);

            redirect(route('checkout', ['order_id' => $order['id']]));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Payment - <?= h(config('site_name', APP_NAME)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?= route('home') ?>"><i class="bi bi-credit-card-2-front me-2"></i><?= h(config('site_name', APP_NAME)) ?></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="<?= route('dashboard') ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                <a class="nav-link" href="<?= route('logout') ?>"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?= flash_alerts() ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>New Payment</h5></div>
                    <div class="card-body">
                        <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger"><?= h($error) ?></div>
                        <?php endforeach; ?>
                        <form method="POST" action="<?= route('new_payment') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="amount">Amount (<?= h(CURRENCY) ?>)</label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="<?= NEW_PAYMENT_MIN ?>" max="<?= NEW_PAYMENT_MAX ?>" value="<?= h($amount) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="description">What is this payment for?</label>
                                <input type="text" class="form-control" id="description" name="description" maxlength="200" value="<?= h($description) ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i>Continue to Checkout</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
