<?php
/**
 * Customer Transaction Detail Route
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

auth_require_auth();

$transactionUid = $_GET['tid'] ?? '';

if (!$transactionUid) {
    redirect(route('payment_history'));
}

$service = new TransactionService();
$transaction = $service->getTransaction($transactionUid);

if (!$transaction || $transaction['customer_id'] !== auth_id()) {
    redirect(route('payment_history'));
}

redirect(route('transaction', ['tid' => $transactionUid]));