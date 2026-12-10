<?php
/**
 * Payment Failed Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$transactionUid = $_GET['tid'] ?? '';
$reason = $_GET['reason'] ?? 'Payment could not be processed';

$transaction = null;
if ($transactionUid) {
    $service = new TransactionService();
    $transaction = $service->getTransaction($transactionUid);
}

$pageTitle = 'Payment Failed';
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
                            <div class="failed-icon mb-4">
                                <i class="bi bi-x-circle-fill text-danger" style="font-size: 4rem;"></i>
                            </div>
                            <h1 class="mb-3">Payment Failed</h1>
                            <p class="text-muted mb-4">We're sorry, but your payment could not be completed.</p>

                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Reason:</strong> <?= h($reason) ?>
                            </div>

                            <?php if ($transaction): ?>
                            <div class="card bg-light mb-4">
                                <div class="card-body text-start">
                                    <h5 class="mb-3"><i class="bi bi-info-circle me-2"></i>Transaction Info</h5>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Transaction ID:</div>
                                        <div class="col-7"><?= h($transaction['transaction_uid']) ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Order ID:</div>
                                        <div class="col-7"><?= h($transaction['order_uid'] ?? 'N/A') ?></div>
                                    </div>
                                    <div class="row mb-0">
                                        <div class="col-5 fw-bold">Amount:</div>
                                        <div class="col-7"><?= formatCurrency($transaction['amount']) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <?php if ($transaction): ?>
                                <a href="<?= route('checkout', ['order_id' => $transaction['order_id']]) ?>" class="btn btn-primary">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Try Again
                                </a>
                                <?php endif; ?>
                                <a href="<?= route('dashboard') ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-house me-1"></i>Back to Dashboard
                                </a>
                            </div>

                            <div class="mt-4 p-3 bg-light rounded">
                                <h6><i class="bi bi-lightbulb me-1"></i>What you can do:</h6>
                                <ul class="text-start small text-muted mb-0">
                                    <li>Check your internet connection and try again</li>
                                    <li>Ensure you have sufficient balance in your account</li>
                                    <li>Try a different payment method</li>
                                    <li>Contact your bank or payment provider if the issue persists</li>
                                    <li>Contact our support at <?= h(config('site_email')) ?> for assistance</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>