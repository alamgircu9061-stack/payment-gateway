<?php
/**
 * Payment Webhook Handler
 * Handles server-to-server notifications from payment gateways
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

$gatewaySlug = $_GET['gateway'] ?? '';

if (!$gatewaySlug) {
    http_response_code(400);
    jsonResponse(['success' => false, 'message' => 'Missing gateway parameter']);
}

$input = file_get_contents('php://input');
$data = json_decode($input, true) ?: ($_POST ?: $_GET);
$headers = getallheaders();

logger_gateway($gatewaySlug, 'Webhook received', [
    'data' => $data,
    'headers' => $headers,
]);

$service = new TransactionService();
$response = $service->processWebhook($gatewaySlug, $data, $headers);

jsonResponse([
    'success' => $response->success,
    'message' => $response->message,
]);