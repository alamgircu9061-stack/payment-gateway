<?php
/**
 * SSLCOMMERZ Payment Gateway Implementation
 * Supports bKash, Nagad, Rocket, Card, Bank, and other methods
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Logger;
use PaymentGateway\Security;
use PaymentGateway\Database;

class SSLCommerzGateway extends BasePaymentGateway
{
    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->name = 'SSLCOMMERZ';
        $this->slug = 'sslcommerz';
        $this->supportedMethods = [
            'bkash', 'nagad', 'rocket', 'card', 'bank', 'upay', 'surecash', 'mcash'
        ];
    }

    private function getBaseUrl(): string
    {
        return $this->sandbox
            ? ($this->config['sandbox_url'] ?? 'https://sandbox.sslcommerz.com')
            : ($this->config['live_url'] ?? 'https://securepay.sslcommerz.com');
    }

    private function getValidationUrl(): string
    {
        return $this->config['validation_url'] ?? ($this->sandbox
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php');
    }

    public function initiatePayment(array $data): PaymentResponse
    {
        $required = ['amount', 'currency', 'tran_id', 'cus_name', 'cus_email', 'cus_phone'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return PaymentResponse::error("Missing required field: {$field}");
            }
        }

        $storeId = $this->config['store_id'] ?? '';
        $storePassword = $this->config['store_password'] ?? '';

        if (empty($storeId) || empty($storePassword)) {
            return PaymentResponse::error('SSLCOMMERZ credentials not configured');
        }

        $postData = [
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'total_amount' => (float)$data['amount'],
            'currency' => $data['currency'],
            'tran_id' => $data['tran_id'],
            'success_url' => $data['success_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=sslcommerz&status=success'),
            'fail_url' => $data['fail_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=sslcommerz&status=failed'),
            'cancel_url' => $data['cancel_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=sslcommerz&status=cancelled'),
            'ipn_url' => $data['ipn_url'] ?? (APP_URL . '/api/payment/webhook.php?gateway=sslcommerz'),
            'cus_name' => $data['cus_name'],
            'cus_email' => $data['cus_email'],
            'cus_phone' => $data['cus_phone'],
            'cus_add1' => $data['cus_address'] ?? '',
            'cus_city' => $data['cus_city'] ?? 'Dhaka',
            'cus_postcode' => $data['cus_postcode'] ?? '1000',
            'cus_country' => $data['cus_country'] ?? 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $data['product_name'] ?? 'Order Payment',
            'product_category' => $data['product_category'] ?? 'General',
            'product_profile' => 'general',
            'value_a' => $data['order_id'] ?? '',
            'value_b' => $data['customer_id'] ?? '',
            'value_c' => $data['payment_method'] ?? '',
        ];

        if (!empty($data['payment_method']) && in_array($data['payment_method'], $this->supportedMethods)) {
            $postData['payment_method'] = $data['payment_method'];
        }

        if (!empty($data['emi_option'])) {
            $postData['emi_option'] = $data['emi_option'];
        }

        $url = $this->getBaseUrl() . '/gwprocess/v4/api.php';

        Logger::gateway($this->slug, 'Initiating payment', [
            'tran_id' => $data['tran_id'],
            'amount' => $data['amount'],
            'method' => $data['payment_method'] ?? 'auto',
        ]);

        try {
            $result = $this->makeRequest('POST', $url, $postData, ['Content-Type: application/x-www-form-urlencoded']);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Gateway returned error', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['status'] ?? '') === 'SUCCESS' && !empty($response['GatewayPageURL'])) {
                Logger::gateway($this->slug, 'Payment initiated successfully', [
                    'tran_id' => $data['tran_id'],
                    'sessionkey' => $response['sessionkey'] ?? null,
                ]);
                return PaymentResponse::pending(
                    'Payment initiated',
                    ['sessionkey' => $response['sessionkey']],
                    $response['GatewayPageURL'],
                    $data['tran_id']
                );
            }

            $errorMsg = $response['failedreason'] ?? 'Payment initiation failed';
            Logger::gateway($this->slug, 'Payment initiation failed', ['reason' => $errorMsg]);
            return PaymentResponse::failed($errorMsg, [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment initiation exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Payment initiation failed: ' . $e->getMessage());
        }
    }

    public function verifyPayment(string $transactionId, array $params = []): PaymentResponse
    {
        $storeId = $this->config['store_id'] ?? '';
        $storePassword = $this->config['store_password'] ?? '';

        if (empty($storeId) || empty($storePassword)) {
            return PaymentResponse::error('SSLCOMMERZ credentials not configured');
        }

        $valId = $params['val_id'] ?? ($params['validation_id'] ?? '');
        if (empty($valId)) {
            return PaymentResponse::error('Validation ID required');
        }

        $url = $this->getValidationUrl();
        $postData = [
            'val_id' => $valId,
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'format' => 'json',
            'v' => 1,
        ];

        Logger::gateway($this->slug, 'Verifying payment', ['tran_id' => $transactionId, 'val_id' => $valId]);

        try {
            // SSLCOMMERZ's validation API is a GET request.
            $result = $this->makeRequest('GET', $url, $postData);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Validation request failed', [], $result['data']);
            }

            $response = $result['data'];

            $status = strtolower($response['status'] ?? '');
            $isValid = in_array($status, ['valid', 'validated'], true);

            Logger::gateway($this->slug, 'Payment verification result', [
                'tran_id' => $transactionId,
                'status' => $status,
                'valid' => $isValid,
            ]);

            if ($isValid) {
                return PaymentResponse::success(
                    'Payment verified successfully',
                    [
                        'amount' => (float)($response['amount'] ?? 0),
                        'currency' => $response['currency'] ?? 'BDT',
                        'card_type' => $response['card_type'] ?? '',
                        'card_no' => $response['card_no'] ?? '',
                        'bank_tran_id' => $response['bank_tran_id'] ?? '',
                        'card_issuer' => $response['card_issuer'] ?? '',
                        'card_brand' => $response['card_brand'] ?? '',
                        'card_sub_brand' => $response['card_sub_brand'] ?? '',
                        'tran_date' => $response['tran_date'] ?? '',
                    ],
                    null,
                    $transactionId,
                    $response['bank_tran_id'] ?? $response['val_id'] ?? ''
                );
            }

            return PaymentResponse::failed(
                'Payment validation failed: ' . ($response['status'] ?? 'Unknown'),
                [],
                $response
            );

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment verification exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Verification failed: ' . $e->getMessage());
        }
    }

    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse
    {
        $storeId = $this->config['store_id'] ?? '';
        $storePassword = $this->config['store_password'] ?? '';

        if (empty($storeId) || empty($storePassword)) {
            return PaymentResponse::error('SSLCOMMERZ credentials not configured');
        }

        $url = $this->getBaseUrl() . '/validator/api/merchantTransIDvalidationAPI.php';
        $postData = [
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'refund_amount' => $amount,
            'refund_remarks' => $reason ?: 'Refund requested',
            'bank_tran_id' => $transactionId,   // SSLCOMMERZ identifies the payment by bank_tran_id
            'v' => 1,
            'format' => 'json',
        ];

        Logger::gateway($this->slug, 'Processing refund', ['tran_id' => $transactionId, 'amount' => $amount]);

        try {
            // SSLCOMMERZ's refund API is a GET request.
            $result = $this->makeRequest('GET', $url, $postData);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Refund request failed', [], $result['data']);
            }

            $response = $result['data'];
            $status = strtolower($response['status'] ?? '');

            if (in_array($status, ['success', 'refunded'], true)) {
                Logger::gateway($this->slug, 'Refund successful', ['tran_id' => $transactionId]);
                return PaymentResponse::success('Refund processed successfully', [
                    'refund_id' => $response['refund_ref_id'] ?? '',
                    'amount' => $amount,
                ], null, $transactionId);
            }

            Logger::gateway($this->slug, 'Refund failed', ['reason' => $response['failed_reason'] ?? 'Unknown']);
            return PaymentResponse::failed('Refund failed: ' . ($response['failed_reason'] ?? 'Unknown'), [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Refund exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Refund failed: ' . $e->getMessage());
        }
    }

    public function getPaymentStatus(string $transactionId): PaymentResponse
    {
        return $this->verifyPayment($transactionId);
    }

    public function processCallback(array $data): PaymentResponse
    {
        $status = strtolower($data['status'] ?? '');
        $tranId = $data['tran_id'] ?? '';
        $valId = $data['val_id'] ?? '';
        $amount = (float)($data['amount'] ?? 0);
        $currency = $data['currency'] ?? 'BDT';
        $cardType = $data['card_type'] ?? '';
        $bankTranId = $data['bank_tran_id'] ?? '';

        Logger::gateway($this->slug, 'Processing callback', [
            'tran_id' => $tranId,
            'status' => $status,
            'val_id' => $valId,
        ]);

        if ($status === 'success' || $status === 'valid') {
            if (!empty($valId)) {
                return $this->verifyPayment($tranId, ['val_id' => $valId]);
            }
            return PaymentResponse::success('Payment successful', [
                'amount' => $amount,
                'currency' => $currency,
                'card_type' => $cardType,
                'bank_tran_id' => $bankTranId,
            ], null, $tranId, $bankTranId);
        }

        if ($status === 'failed') {
            return PaymentResponse::failed('Payment failed', [
                'amount' => $amount,
                'currency' => $currency,
            ]);
        }

        if ($status === 'cancelled') {
            return PaymentResponse::failed('Payment cancelled by user', [
                'amount' => $amount,
                'currency' => $currency,
            ]);
        }

        return PaymentResponse::failed('Unknown callback status: ' . $status, $data);
    }

    public function validateCallback(array $data): bool
    {
        $required = ['tran_id', 'status', 'amount', 'currency'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }

        $storeId = $this->config['store_id'] ?? '';
        $storePassword = $this->config['store_password'] ?? '';

        if (empty($storeId) || empty($storePassword)) {
            return false;
        }

        $valId = $data['val_id'] ?? '';
        if (empty($valId)) {
            return false;
        }

        try {
            $result = $this->verifyPayment($data['tran_id'], ['val_id' => $valId]);
            return $result->success;
        } catch (\Throwable) {
            return false;
        }
    }
}