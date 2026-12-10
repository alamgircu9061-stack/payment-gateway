<?php
/**
 * Transaction Service
 * Handles payment processing, order management, and transaction lifecycle
 */

declare(strict_types=1);

namespace PaymentGateway;

use PaymentGateway\Gateways\GatewayFactory;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Security;
use PaymentGateway\Database;
use PaymentGateway\Logger;

class TransactionService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        GatewayFactory::init();
    }

    public function createOrder(array $data): array
    {
        return $this->db->transactional(function () use ($data) {
            $orderUid = Security::generateOrderId();
            $customerId = $data['customer_id'] ?? null;

            $orderData = [
                'order_uid' => $orderUid,
                'customer_id' => $customerId,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'customer_address' => $data['customer_address'] ?? '',
                'subtotal' => $data['subtotal'] ?? 0,
                'tax_amount' => $data['tax_amount'] ?? 0,
                'shipping_amount' => $data['shipping_amount'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'total_amount' => $data['total_amount'],
                'currency' => $data['currency'] ?? CURRENCY,
                'status' => 'pending',
                'notes' => $data['notes'] ?? '',
                'metadata' => json_encode($data['metadata'] ?? []),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            ];

            $orderId = $this->db->insert('orders', $orderData);

            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $this->db->insert('order_items', [
                        'order_id' => $orderId,
                        'product_id' => $item['product_id'] ?? '',
                        'product_name' => $item['name'],
                        'product_description' => $item['description'] ?? '',
                        'quantity' => $item['quantity'] ?? 1,
                        'unit_price' => $item['unit_price'] ?? 0,
                        'total_price' => ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1),
                        'metadata' => json_encode($item['metadata'] ?? []),
                    ]);
                }
            }

            Logger::info('Order created', ['order_id' => $orderId, 'order_uid' => $orderUid, 'amount' => $data['total_amount']]);

            return [
                'id' => $orderId,
                'order_uid' => $orderUid,
                'total_amount' => $data['total_amount'],
            ];
        });
    }

    public function initiatePayment(array $data): PaymentResponse
    {
        $idempotencyKey = $data['idempotency_key'] ?? Security::generateIdempotencyKey();

        $existing = $this->db->fetchOne(
            "SELECT * FROM transactions WHERE idempotency_key = ?",
            [$idempotencyKey]
        );

        if ($existing) {
            Logger::warning('Duplicate payment attempt blocked', ['idempotency_key' => $idempotencyKey]);
            return PaymentResponse::error('Duplicate payment request');
        }

        $gatewaySlug = $data['gateway'] ?? config('default_gateway', 'sslcommerz');
        $gateway = GatewayFactory::get($gatewaySlug);

        if (!$gateway) {
            return PaymentResponse::error('Payment gateway not available');
        }

        $transactionUid = Security::generateTransactionId();
        $orderId = $data['order_id'];

        $order = $this->db->fetchOne("SELECT * FROM orders WHERE id = ?", [$orderId]);
        if (!$order) {
            return PaymentResponse::error('Order not found');
        }

        $gatewayConfig = GatewayFactory::getGatewayConfigs()[$gatewaySlug] ?? [];
        $gatewayId = $gatewayConfig['id'] ?? 1;

        $paymentData = [
            'amount' => $order['total_amount'],
            'currency' => $order['currency'],
            'tran_id' => $transactionUid,
            'cus_name' => $order['customer_name'],
            'cus_email' => $order['customer_email'],
            'cus_phone' => $order['customer_phone'],
            'cus_address' => $order['customer_address'],
            'cus_city' => $data['cus_city'] ?? 'Dhaka',
            'cus_postcode' => $data['cus_postcode'] ?? '1000',
            'cus_country' => $data['cus_country'] ?? 'Bangladesh',
            'success_url' => $data['success_url'] ?? (APP_URL . '/payment/success.php?tid=' . $transactionUid),
            'fail_url' => $data['fail_url'] ?? (APP_URL . '/payment/failed.php?tid=' . $transactionUid),
            'cancel_url' => $data['cancel_url'] ?? (APP_URL . '/payment/cancelled.php?tid=' . $transactionUid),
            'ipn_url' => $data['ipn_url'] ?? (APP_URL . '/api/payment/webhook.php?gateway=' . $gatewaySlug),
            'product_name' => $data['product_name'] ?? 'Order #' . $order['order_uid'],
            'product_category' => $data['product_category'] ?? 'General',
            'payment_method' => $data['payment_method'] ?? '',
            'order_id' => $orderId,
            'customer_id' => $order['customer_id'],
        ];

        $this->db->insert('transactions', [
            'transaction_uid' => $transactionUid,
            'order_id' => $orderId,
            'gateway_id' => $gatewayId,
            'customer_id' => $order['customer_id'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'customer_phone' => $order['customer_phone'],
            'amount' => $order['total_amount'],
            'currency' => $order['currency'],
            'payment_method' => $data['payment_method'] ?? 'auto',
            'status' => 'initiated',
            'idempotency_key' => $idempotencyKey,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]);

        Logger::payment('Payment initiated', [
            'transaction_uid' => $transactionUid,
            'order_id' => $orderId,
            'gateway' => $gatewaySlug,
            'amount' => $order['total_amount'],
        ]);

        $response = $gateway->initiatePayment($paymentData);

        if ($response->success) {
            $updateData = ['status' => $response->status ?? 'pending'];
            if ($response->gatewayTransactionId) {
                $updateData['gateway_transaction_id'] = $response->gatewayTransactionId;
            }
            $this->db->update('transactions', $updateData, 'transaction_uid = ?', [$transactionUid]);
        } else {
            $this->db->update('transactions', [
                'status' => 'failed',
                'gateway_response' => json_encode($response->rawResponse),
                'failed_at' => date('Y-m-d H:i:s'),
            ], 'transaction_uid = ?', [$transactionUid]);
        }

        $this->logPayment($transactionUid, $gatewayId, 'initiate', $paymentData, $response->toArray());

        return $response;
    }

    public function verifyPayment(string $transactionUid, array $params = []): PaymentResponse
    {
        $transaction = $this->db->fetchOne(
            "SELECT t.*, pg.slug as gateway_slug FROM transactions t JOIN payment_gateways pg ON t.gateway_id = pg.id WHERE t.transaction_uid = ?",
            [$transactionUid]
        );

        if (!$transaction) {
            return PaymentResponse::error('Transaction not found');
        }

        if (in_array($transaction['status'], ['success', 'completed'], true)) {
            return PaymentResponse::success('Payment already verified', [], null, $transactionUid, $transaction['gateway_transaction_id']);
        }

        $gateway = GatewayFactory::get($transaction['gateway_slug']);
        if (!$gateway) {
            return PaymentResponse::error('Gateway not available');
        }

        $response = $gateway->verifyPayment($transactionUid, $params);

        if ($response->success) {
            $this->handleSuccessfulPayment($transaction, $response);
        } else {
            $this->db->update('transactions', [
                'status' => 'failed',
                'gateway_response' => json_encode($response->rawResponse),
                'failed_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$transaction['id']]);
        }

        $this->logPayment($transaction['id'], $transaction['gateway_id'], 'verify', $params, $response->toArray());

        return $response;
    }

    private function handleSuccessfulPayment(array $transaction, PaymentResponse $response): void
    {
        $this->db->transactional(function () use ($transaction, $response) {
            $now = date('Y-m-d H:i:s');

            $this->db->update('transactions', [
                'status' => 'success',
                'gateway_transaction_id' => $response->gatewayTransactionId,
                'gateway_response' => json_encode($response->rawResponse),
                'paid_at' => $now,
                'gateway_status' => 'valid',
            ], 'id = ?', [$transaction['id']]);

            $this->db->update('orders', [
                'status' => 'confirmed',
            ], 'id = ?', [$transaction['order_id']]);

            Logger::payment('Payment successful', [
                'transaction_uid' => $transaction['transaction_uid'],
                'order_id' => $transaction['order_id'],
                'amount' => $transaction['amount'],
                'gateway_txn_id' => $response->gatewayTransactionId,
            ]);

            $this->sendPaymentConfirmation($transaction, $response);
        });
    }

    public function processCallback(string $gatewaySlug, array $data): PaymentResponse
    {
        $gateway = GatewayFactory::get($gatewaySlug);
        if (!$gateway) {
            return PaymentResponse::error('Gateway not available');
        }

        if (!$gateway->validateCallback($data)) {
            Logger::security('Invalid callback signature', ['gateway' => $gatewaySlug, 'data' => $data]);
            return PaymentResponse::error('Invalid callback');
        }

        $response = $gateway->processCallback($data);

        $tranId = (string)($data['tran_id'] ?? $data['order_id'] ?? $data['merchantInvoiceNumber'] ?? $data['mer_txnid'] ?? '');
        if ($tranId === '') {
            return $response;
        }

        $transaction = $this->db->fetchOne(
            "SELECT * FROM transactions WHERE transaction_uid = ?",
            [$tranId]
        );
        if (!$transaction) {
            return $response;
        }

        $this->logPayment($transaction['id'], $transaction['gateway_id'], 'callback', $data, $response->toArray());

        if (in_array($transaction['status'], ['success', 'completed'], true)) {
            return PaymentResponse::success('Payment already verified', [], null, $tranId, $transaction['gateway_transaction_id']);
        }

        if ($response->success) {
            // Never trust browser-supplied callback data. Confirm the payment with the
            // gateway server-to-server before marking anything as paid.
            // SSLCOMMERZ's validateCallback()/processCallback() already ran a server-side
            // validation above, so it is not repeated (avoids extra API calls).
            $verified = $gatewaySlug === 'sslcommerz'
                ? $response
                : $gateway->verifyPayment($tranId, $data);

            $verifiedAmount = $verified->data['amount'] ?? null;
            $amountMismatch = $verifiedAmount !== null
                && abs((float)$verifiedAmount - (float)$transaction['amount']) > 0.01;

            if ($amountMismatch) {
                Logger::security('Callback amount mismatch', [
                    'gateway' => $gatewaySlug,
                    'transaction_uid' => $tranId,
                    'expected' => $transaction['amount'],
                    'received' => $verifiedAmount,
                ]);
                $verified = PaymentResponse::failed('Amount mismatch', [], $verified->rawResponse);
            }

            if ($verified->success) {
                $this->handleSuccessfulPayment($transaction, $verified->gatewayTransactionId ? $verified : $response);
                return $response;
            }

            $response = $verified;
        }

        $this->db->update('transactions', [
            'status' => 'failed',
            'gateway_response' => json_encode($response->rawResponse),
            'failed_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$transaction['id']]);

        return $response;
    }

    public function processWebhook(string $gatewaySlug, array $data, array $headers = []): PaymentResponse
    {
        $gateway = GatewayFactory::get($gatewaySlug);
        if (!$gateway) {
            return PaymentResponse::error('Gateway not available');
        }

        $gatewayRow = $this->db->fetchOne("SELECT id FROM payment_gateways WHERE slug = ?", [$gatewaySlug]);
        if (!$gatewayRow) {
            return PaymentResponse::error('Gateway not available');
        }

        $this->db->insert('webhook_events', [
            'event_uid' => Security::generateSecureToken(16),
            'gateway_id' => (int)$gatewayRow['id'],
            'event_type' => $data['event_type'] ?? 'payment_update',
            'payload' => json_encode($data),
            'headers' => json_encode(Logger::maskSensitive($headers)),
            'signature' => $headers['X-KM-Auth-Token'] ?? $headers['X-Signature'] ?? '',
            'is_verified' => $gateway->validateCallback($data) ? 1 : 0,
        ]);

        // Success is never taken from the webhook body itself: verifyPayment() asks the
        // gateway directly, so a forged webhook cannot mark an order as paid.
        if (($data['status'] ?? '') === 'success' || ($data['transaction_status'] ?? '') === 'Success') {
            $tranId = $data['tran_id'] ?? $data['order_id'] ?? $data['merchantInvoiceNumber'] ?? $data['mer_txnid'] ?? '';

            if ($tranId) {
                return $this->verifyPayment((string)$tranId, $data);
            }
        }

        return PaymentResponse::success('Webhook processed');
    }

    public function requestRefund(array $data): array
    {
        return $this->db->transactional(function () use ($data) {
            $transaction = $this->db->fetchOne(
                "SELECT * FROM transactions WHERE id = ? AND status IN ('success', 'partially_refunded') FOR UPDATE",
                [$data['transaction_id']]
            );

            if (!$transaction) {
                throw new \RuntimeException('Transaction not found or not refundable');
            }

            // Everything already refunded or waiting to be refunded counts against the total.
            $committed = (float)$this->db->fetchColumn(
                "SELECT COALESCE(SUM(amount), 0) FROM refunds
                 WHERE transaction_id = ? AND status IN ('requested', 'approved', 'processing', 'completed')",
                [$transaction['id']]
            );

            if ($committed + (float)$data['amount'] > (float)$transaction['amount'] + 0.001) {
                throw new \RuntimeException('Refund amount exceeds the remaining refundable amount');
            }

            $refundUid = Security::generateRefundId();

            $refundId = $this->db->insert('refunds', [
                'refund_uid' => $refundUid,
                'transaction_id' => $transaction['id'],
                'order_id' => $transaction['order_id'],
                'customer_id' => $transaction['customer_id'],
                'amount' => $data['amount'],
                'currency' => $transaction['currency'],
                'reason' => $data['reason'],
                'reason_code' => $data['reason_code'] ?? '',
                'status' => 'requested',
            ]);

            Logger::info('Refund requested', ['refund_uid' => $refundUid, 'transaction_id' => $transaction['id']]);

            return [
                'id' => $refundId,
                'refund_uid' => $refundUid,
                'status' => 'requested',
            ];
        });
    }

    public function processRefund(int $refundId): PaymentResponse
    {
        // Claim the refund first so a double click / second admin cannot refund twice.
        $claimed = $this->db->update('refunds', ['status' => 'processing'], "id = ? AND status = 'requested'", [$refundId]);
        if ($claimed !== 1) {
            return PaymentResponse::error('Refund not found or already processed');
        }

        $refund = $this->db->fetchOne(
            "SELECT r.*, t.gateway_id, pg.slug AS gateway_slug, t.gateway_transaction_id,
                    t.amount AS transaction_amount, t.refund_amount AS transaction_refunded
             FROM refunds r
             JOIN transactions t ON r.transaction_id = t.id
             JOIN payment_gateways pg ON t.gateway_id = pg.id
             WHERE r.id = ?",
            [$refundId]
        );

        $fail = function (string $message, array $raw = []) use ($refundId): PaymentResponse {
            $this->db->update('refunds', [
                'status' => 'failed',
                'gateway_response' => json_encode($raw),
                'processed_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$refundId]);
            return PaymentResponse::error($message);
        };

        if (!$refund) {
            return $fail('Refund data not found');
        }

        $gateway = GatewayFactory::get($refund['gateway_slug']);
        if (!$gateway) {
            return $fail('Gateway not available');
        }

        try {
            $response = $gateway->refundPayment((string)$refund['gateway_transaction_id'], (float)$refund['amount'], (string)($refund['reason'] ?? ''));
        } catch (\Throwable $e) {
            Logger::error('Refund gateway call failed', ['refund_id' => $refundId, 'error' => $e->getMessage()]);
            return $fail('Gateway error: ' . $e->getMessage());
        }

        $now = date('Y-m-d H:i:s');

        if ($response->success) {
            $totalRefunded = (float)($refund['transaction_refunded'] ?? 0) + (float)$refund['amount'];
            $fullyRefunded = $totalRefunded + 0.001 >= (float)$refund['transaction_amount'];

            $this->db->transactional(function () use ($refundId, $refund, $response, $now, $totalRefunded, $fullyRefunded) {
                $this->db->update('refunds', [
                    'status' => 'completed',
                    'gateway_refund_id' => $response->data['refund_id'] ?? '',
                    'gateway_response' => json_encode($response->rawResponse),
                    'processed_at' => $now,
                    'completed_at' => $now,
                ], 'id = ?', [$refundId]);

                $this->db->update('transactions', [
                    'status' => $fullyRefunded ? 'refunded' : 'partially_refunded',
                    'refund_amount' => $totalRefunded,
                    'refunded_at' => $now,
                ], 'id = ?', [$refund['transaction_id']]);

                if ($fullyRefunded) {
                    $this->db->update('orders', ['status' => 'refunded'], 'id = ?', [$refund['order_id']]);
                }
            });

            Logger::info('Refund completed', ['refund_id' => $refundId, 'gateway_refund_id' => $response->data['refund_id'] ?? '']);
        } else {
            $this->db->update('refunds', [
                'status' => 'failed',
                'gateway_response' => json_encode($response->rawResponse),
                'processed_at' => $now,
            ], 'id = ?', [$refundId]);
        }

        return $response;
    }

    private function logPayment(
        int|string $transactionRef,
        int|string $gatewayId,
        string $requestType,
        array $requestData,
        array $responseData
    ): void {
        // DB ids arrive as strings and initiatePayment() only knows the transaction UID.
        $transactionId = is_numeric($transactionRef)
            ? (int)$transactionRef
            : (int)$this->db->fetchColumn('SELECT id FROM transactions WHERE transaction_uid = ?', [$transactionRef]);

        $this->db->insert('payment_logs', [
            'transaction_id' => $transactionId,
            'gateway_id' => (int)$gatewayId,
            'request_type' => $requestType,
            'request_url' => $requestData['url'] ?? '',
            'request_method' => $requestData['method'] ?? 'POST',
            'request_headers' => json_encode(Logger::maskSensitive($requestData['headers'] ?? [])),
            'request_body' => json_encode(Logger::maskSensitive($requestData)),
            'response_code' => $responseData['http_code'] ?? 0,
            'response_body' => json_encode(Logger::maskSensitive($responseData)),
            'error_message' => $responseData['error'] ?? '',
        ]);
    }

    private function sendPaymentConfirmation(array $transaction, PaymentResponse $response): void
    {
        // Email sending would go here
        Logger::info('Payment confirmation email queued', [
            'email' => $transaction['customer_email'],
            'transaction_uid' => $transaction['transaction_uid'],
        ]);
    }

    public function getTransaction(string $transactionUid): ?array
    {
        return $this->db->fetchOne(
            "SELECT t.*, o.order_uid, o.status as order_status
             FROM transactions t
             LEFT JOIN orders o ON t.order_id = o.id
             WHERE t.transaction_uid = ?",
            [$transactionUid]
        );
    }

    public function getTransactionsByCustomer(int $customerId, int $limit = 20, int $offset = 0): array
    {
        return $this->db->fetchAll(
            "SELECT t.*, o.order_uid
             FROM transactions t
             LEFT JOIN orders o ON t.order_id = o.id
             WHERE t.customer_id = ?
             ORDER BY t.created_at DESC
             LIMIT ? OFFSET ?",
            [$customerId, $limit, $offset]
        );
    }

    public function getTransactionStats(): array
    {
        $stats = $this->db->fetchAll(
            "SELECT status, COUNT(*) as count, SUM(amount) as total
             FROM transactions
             GROUP BY status"
        );

        $result = [
            'total_transactions' => 0,
            'total_revenue' => 0,
            'by_status' => [],
        ];

        foreach ($stats as $stat) {
            $result['total_transactions'] += $stat['count'];
            if (in_array($stat['status'], ['success', 'completed'])) {
                $result['total_revenue'] += $stat['total'] ?? 0;
            }
            $result['by_status'][$stat['status']] = [
                'count' => $stat['count'],
                'total' => $stat['total'] ?? 0,
            ];
        }

        return $result;
    }

    public function getRevenueReport(string $period = 'daily', string $startDate = '', string $endDate = ''): array
    {
        $dateFormat = match ($period) {
            'daily' => '%Y-%m-%d',
            'monthly' => '%Y-%m',
            'yearly' => '%Y',
            default => '%Y-%m-%d',
        };

        $where = "status IN ('success', 'completed')";
        $params = [];

        if ($startDate) {
            $where .= " AND DATE(paid_at) >= ?";
            $params[] = $startDate;
        }
        if ($endDate) {
            $where .= " AND DATE(paid_at) <= ?";
            $params[] = $endDate;
        }

        $sql = "
            SELECT DATE_FORMAT(paid_at, ?) as period,
                   COUNT(*) as transactions,
                   SUM(amount) as revenue
            FROM transactions
            WHERE $where
            GROUP BY period
            ORDER BY period DESC
        ";

        array_unshift($params, $dateFormat);
        return $this->db->fetchAll($sql, $params);
    }
}