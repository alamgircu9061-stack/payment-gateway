<?php
/**
 * Admin Create Refund Request
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

auth_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$transactionId = (int)($_POST['transaction_id'] ?? 0);
$back = route('admin_transaction_detail', ['id' => $transactionId]);

if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token');
    redirect($back);
}

$amount = (float)($_POST['amount'] ?? 0);
$reason = trim((string)($_POST['reason'] ?? ''));

if (!$transactionId || $amount <= 0 || $reason === '') {
    flash('error', 'Refund amount and reason are required');
    redirect($back);
}

try {
    $result = (new TransactionService())->requestRefund([
        'transaction_id' => $transactionId,
        'amount' => $amount,
        'reason' => $reason,
    ]);
    flash('success', 'Refund requested');
    redirect(route('admin_refund_detail', ['id' => $result['id']]));
} catch (\Throwable $e) {
    flash('error', $e->getMessage());
    redirect($back);
}
