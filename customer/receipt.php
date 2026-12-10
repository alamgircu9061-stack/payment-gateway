<?php
/**
 * Payment Receipt Generator
 * Generates PDF receipt for download
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$transactionUid = $_GET['tid'] ?? '';

if (!$transactionUid) {
    http_response_code(404);
    exit('Transaction not found');
}

$service = new TransactionService();
$transaction = $service->getTransaction($transactionUid);

if (!$transaction) {
    http_response_code(404);
    exit('Transaction not found');
}

$orderItems = db()->fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$transaction['order_id']]);

$receiptNumber = 'RCP-' . date('Ymd') . '-' . strtoupper(substr($transactionUid, -8));

// Check if PDF generation is requested
$format = $_GET['format'] ?? 'html';

if ($format === 'pdf') {
    // For PDF, we would use a library like Dompdf or TCPDF
    // For now, return HTML with print styles
    header('Content-Type: text/html; charset=utf-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= h($receiptNumber) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; margin: 0; }
            .card { border: none; box-shadow: none; }
            .card-body { padding: 0; }
        }
        .receipt-header { border-bottom: 2px solid #0d6efd; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .receipt-footer { border-top: 1px solid #dee2e6; padding-top: 1rem; margin-top: 1.5rem; }
        .table th, .table td { padding: 0.5rem; }
        .company-logo { max-height: 80px; }
    </style>
</head>
<body class="bg-white">
    <div class="container py-4">
        <div class="no-print text-center mb-4">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Print / Save as PDF
            </button>
            <a href="<?= route('transaction_detail', ['tid' => $transactionUid]) ?>" class="btn btn-outline-secondary ms-2">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <div class="receipt-header text-center">
                    <div class="mb-2">
                        <i class="bi bi-credit-card-2-front text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h2 class="mb-1"><?= h(config('site_name', APP_NAME)) ?></h2>
                    <p class="text-muted mb-0">Official Payment Receipt</p>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-2">Receipt Details</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr><td class="fw-bold">Receipt #:</td><td><?= h($receiptNumber) ?></td></tr>
                                <tr><td class="fw-bold">Date:</td><td><?= formatDate($transaction['paid_at'] ?? $transaction['created_at']) ?></td></tr>
                                <tr><td class="fw-bold">Transaction ID:</td><td><code><?= h($transaction['transaction_uid']) ?></code></td></tr>
                                <tr><td class="fw-bold">Gateway Ref:</td><td><code><?= h($transaction['gateway_transaction_id'] ?? 'N/A') ?></code></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-2">Customer Information</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr><td class="fw-bold">Name:</td><td><?= h($transaction['customer_name']) ?></td></tr>
                                <tr><td class="fw-bold">Email:</td><td><?= h($transaction['customer_email']) ?></td></tr>
                                <tr><td class="fw-bold">Phone:</td><td><?= h($transaction['customer_phone']) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <h6 class="text-muted mb-3">Payment Details</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Description</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orderItems)): ?>
                            <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><?= h($item['product_name']) ?></td>
                                <td class="text-end"><?= (int)$item['quantity'] ?></td>
                                <td class="text-end"><?= formatCurrency($item['unit_price']) ?></td>
                                <td class="text-end"><?= formatCurrency($item['total_price']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td><?= h($transaction['product_name'] ?? 'Order Payment') ?></td>
                                <td class="text-end">1</td>
                                <td class="text-end"><?= formatCurrency($transaction['amount']) ?></td>
                                <td class="text-end"><?= formatCurrency($transaction['amount']) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end fw-bold">Subtotal</td>
                                <td class="text-end fw-bold"><?= formatCurrency($transaction['amount']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-bold">Payment Method</td>
                                <td class="text-end"><?= paymentMethodBadge($transaction['payment_method']) ?></td>
                            </tr>
                            <tr class="table-primary">
                                <td colspan="3" class="text-end fw-bold fs-5">Total Paid</td>
                                <td class="text-end fw-bold fs-5 text-primary"><?= formatCurrency($transaction['amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="receipt-footer text-center text-muted small">
                    <p class="mb-1"><strong>Status:</strong> <?= statusBadge($transaction['status']) ?></p>
                    <p class="mb-0">This is a computer-generated receipt. No signature required.</p>
                    <p class="mb-0 mt-2">Thank you for your payment!</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.onload = function() {
            if (window.location.search.includes('auto_print=1')) {
                window.print();
            }
        };
    </script>
</body>
</html>