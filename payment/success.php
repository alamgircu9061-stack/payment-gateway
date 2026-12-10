<?php
/**
 * Payment Success Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$transactionUid = $_GET['tid'] ?? '';

$transaction = null;
if ($transactionUid) {
    $service = new TransactionService();
    $transaction = $service->getTransaction($transactionUid);
}

$pageTitle = 'Payment Successful';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/payment.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="min-vh-100 d-flex align-items-center justify-content-center bg-light px-3">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center p-5">
                            <div class="success-icon mb-4">
                                <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                            </div>
                            <h1 class="mb-3">Payment Successful!</h1>
                            <p class="text-muted mb-4">Thank you for your payment. Your transaction has been processed successfully.</p>

                            <?php if ($transaction): ?>
                            <div class="card bg-light mb-4">
                                <div class="card-body text-start">
                                    <h5 class="mb-3"><i class="bi bi-receipt me-2"></i>Transaction Details</h5>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Transaction ID:</div>
                                        <div class="col-7"><?= h($transaction['transaction_uid']) ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Order ID:</div>
                                        <div class="col-7"><?= h($transaction['order_uid'] ?? 'N/A') ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Amount:</div>
                                        <div class="col-7 text-primary fw-bold"><?= formatCurrency($transaction['amount']) ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Payment Method:</div>
                                        <div class="col-7"><?= paymentMethodBadge($transaction['payment_method']) ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Gateway Reference:</div>
                                        <div class="col-7"><?= h($transaction['gateway_transaction_id'] ?? 'N/A') ?></div>
                                    </div>
                                    <div class="row mb-0">
                                        <div class="col-5 fw-bold">Date & Time:</div>
                                        <div class="col-7"><?= formatDate($transaction['paid_at'] ?? $transaction['created_at']) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <?php if ($transaction): ?>
                                <a href="<?= route('receipt', ['tid' => $transaction['transaction_uid']]) ?>" class="btn btn-primary">
                                    <i class="bi bi-download me-1"></i>Download Receipt
                                </a>
                                <?php endif; ?>
                                <a href="<?= route('dashboard') ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-house me-1"></i>Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4 text-muted small">
                        <p class="mb-0">If you have any questions, contact support at <?= h(config('site_email')) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>