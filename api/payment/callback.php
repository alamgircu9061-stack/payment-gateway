<?php
/**
 * Payment Callback Handler
 * Handles browser redirect callbacks from payment gateways
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

$gatewaySlug = $_GET['gateway'] ?? '';
$status = $_GET['status'] ?? '';

if (!$gatewaySlug) {
    http_response_code(400);
    exit('Missing gateway parameter');
}

$service = new TransactionService();

$callbackData = $_POST ?: $_GET;
$callbackData['gateway'] = $gatewaySlug;

logger_gateway($gatewaySlug, 'Callback received', [
    'status' => $status,
    'data' => $callbackData,
]);

$response = $service->processCallback($gatewaySlug, $callbackData);

$transactionUid = $callbackData['tran_id'] ?? $callbackData['order_id'] ?? $callbackData['merchantInvoiceNumber'] ?? $callbackData['mer_txnid'] ?? '';

if ($transactionUid) {
    $transaction = db()->fetchOne(
        "SELECT * FROM transactions WHERE transaction_uid = ?",
        [$transactionUid]
    );

    if ($transaction) {
        if ($response->success) {
            $redirectUrl = APP_URL . '/payment/success.php?tid=' . $transactionUid;
        } else {
            $redirectUrl = APP_URL . '/payment/failed.php?tid=' . $transactionUid . '&reason=' . urlencode($response->message);
        }
    } else {
        $redirectUrl = APP_URL . '/payment/failed.php?reason=transaction_not_found';
    }
} else {
    $redirectUrl = $response->success ? APP_URL . '/payment/success.php' : APP_URL . '/payment/failed.php';
}

if (isset($_GET['no_redirect']) && $_GET['no_redirect'] === '1') {
    jsonResponse([
        'success' => $response->success,
        'message' => $response->message,
        'redirect_url' => $redirectUrl,
    ]);
}

header('Location: ' . $redirectUrl);
exit;