<?php
/**
 * bKash Direct Payment Gateway Implementation
 * Uses bKash Tokenized API
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Logger;

class BkashGateway extends BasePaymentGateway
{
    private ?string $token = null;
    private int $tokenExpiry = 0;

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->name = 'bKash Direct';
        $this->slug = 'bkash';
        $this->supportedMethods = ['bkash'];
    }

    private function getBaseUrl(): string
    {
        return $this->sandbox
            ? ($this->config['sandbox_url'] ?? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta')
            : ($this->config['live_url'] ?? 'https://tokenized.pay.bka.sh/v1.2.0-beta');
    }

    private function getAuthToken(): string
    {
        if ($this->token && time() < $this->tokenExpiry - 60) {
            return $this->token;
        }

        $appKey = $this->config['app_key'] ?? '';
        $appSecret = $this->config['app_secret'] ?? '';
        $username = $this->config['username'] ?? '';
        $password = $this->config['password'] ?? '';

        if (empty($appKey) || empty($appSecret) || empty($username) || empty($password)) {
            throw new \RuntimeException('bKash credentials not configured');
        }

        $url = $this->getBaseUrl() . '/tokenized/checkout/token/grant';
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'username: ' . $username,
            'password: ' . $password,
        ];
        $data = ['app_key' => $appKey, 'app_secret' => $appSecret];

        $result = $this->makeRequest('POST', $url, $data, $headers);

        if ($result['code'] !== 200 || empty($result['data']['id_token'])) {
            throw new \RuntimeException('Failed to obtain bKash token: ' . ($result['data']['errorMessage'] ?? 'Unknown'));
        }

        $this->token = $result['data']['id_token'];
        $this->tokenExpiry = time() + ($result['data']['expires_in'] ?? 3600);

        return $this->token;
    }

    public function initiatePayment(array $data): PaymentResponse
    {
        try {
            $token = $this->getAuthToken();
        } catch (\Throwable $e) {
            return PaymentResponse::error($e->getMessage());
        }

        $postData = [
            'mode' => '0011', // Payment mode
            'payerReference' => $data['cus_phone'] ?? '',
            'callbackURL' => $data['success_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=bkash&status=success'),
            'amount' => (float)$data['amount'],
            'currency' => $data['currency'],
            'intent' => 'sale',
            'merchantInvoiceNumber' => $data['tran_id'],
        ];

        $url = $this->getBaseUrl() . '/tokenized/checkout/create';
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: ' . $token,
            'X-APP-Key: ' . ($this->config['app_key'] ?? ''),
        ];

        Logger::gateway($this->slug, 'Initiating payment', ['invoice' => $data['tran_id']]);

        try {
            $result = $this->makeRequest('POST', $url, $postData, $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Gateway returned error', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['statusCode'] ?? '') === '0000' && !empty($response['bkashURL'])) {
                return PaymentResponse::pending(
                    'Payment initiated',
                    ['paymentID' => $response['paymentID'] ?? ''],
                    $response['bkashURL'],
                    $data['tran_id']
                );
            }

            return PaymentResponse::failed($response['statusMessage'] ?? 'Payment initiation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment initiation exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Payment initiation failed: ' . $e->getMessage());
        }
    }

    public function verifyPayment(string $transactionId, array $params = []): PaymentResponse
    {
        try {
            $token = $this->getAuthToken();
        } catch (\Throwable $e) {
            return PaymentResponse::error($e->getMessage());
        }

        $paymentId = $params['paymentID'] ?? $params['payment_id'] ?? '';

        if (empty($paymentId)) {
            return PaymentResponse::error('Payment ID required for verification');
        }

        $url = $this->getBaseUrl() . '/tokenized/checkout/execute';
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: ' . $token,
            'X-APP-Key: ' . ($this->config['app_key'] ?? ''),
        ];
        $data = ['paymentID' => $paymentId];

        Logger::gateway($this->slug, 'Verifying payment', ['paymentID' => $paymentId]);

        try {
            $result = $this->makeRequest('POST', $url, $data, $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Validation request failed', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['statusCode'] ?? '') === '0000' && ($response['transactionStatus'] ?? '') === 'Completed') {
                return PaymentResponse::success('Payment verified successfully', [
                    'amount' => (float)($response['amount'] ?? 0),
                    'currency' => $response['currency'] ?? 'BDT',
                    'payment_method' => 'bkash',
                    'bank_tran_id' => $response['trxID'] ?? '',
                    'payer_reference' => $response['payerReference'] ?? '',
                ], null, $transactionId, $response['trxID'] ?? '');
            }

            return PaymentResponse::failed('Payment validation failed: ' . ($response['statusMessage'] ?? 'Unknown'), [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment verification exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Verification failed: ' . $e->getMessage());
        }
    }

    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse
    {
        try {
            $token = $this->getAuthToken();
        } catch (\Throwable $e) {
            return PaymentResponse::error($e->getMessage());
        }

        $paymentId = $params['paymentID'] ?? '';

        if (empty($paymentId)) {
            return PaymentResponse::error('Payment ID required for refund');
        }

        $url = $this->getBaseUrl() . '/tokenized/checkout/refund';
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: ' . $token,
            'X-APP-Key: ' . ($this->config['app_key'] ?? ''),
        ];
        $data = [
            'paymentID' => $paymentId,
            'amount' => $amount,
            'trxID' => $params['trxID'] ?? '',
            'sku' => $transactionId,
            'reason' => $reason ?: 'Refund requested',
        ];

        Logger::gateway($this->slug, 'Processing refund', ['paymentID' => $paymentId, 'amount' => $amount]);

        try {
            $result = $this->makeRequest('POST', $url, $data, $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Refund request failed', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['statusCode'] ?? '') === '0000') {
                return PaymentResponse::success('Refund processed successfully', [
                    'refund_id' => $response['refundTrxID'] ?? '',
                    'amount' => $amount,
                ], null, $transactionId);
            }

            return PaymentResponse::failed('Refund failed: ' . ($response['statusMessage'] ?? 'Unknown'), [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Refund exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Refund failed: ' . $e->getMessage());
        }
    }

    public function getPaymentStatus(string $transactionId): PaymentResponse
    {
        try {
            $token = $this->getAuthToken();
        } catch (\Throwable $e) {
            return PaymentResponse::error($e->getMessage());
        }

        $url = $this->getBaseUrl() . '/tokenized/checkout/status';
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: ' . $token,
            'X-APP-Key: ' . ($this->config['app_key'] ?? ''),
        ];
        $data = ['paymentID' => $params['paymentID'] ?? ''];

        $result = $this->makeRequest('POST', $url, $data, $headers);

        if ($result['code'] !== 200) {
            return PaymentResponse::failed('Status check failed', [], $result['data']);
        }

        $response = $result['data'];
        return PaymentResponse::success('Status retrieved', $response);
    }

    public function processCallback(array $data): PaymentResponse
    {
        $paymentId = $data['paymentID'] ?? '';
        $status = $data['status'] ?? '';

        Logger::gateway($this->slug, 'Processing callback', ['paymentID' => $paymentId, 'status' => $status]);

        if ($status === 'success' || $status === 'completed') {
            return $this->verifyPayment($data['merchantInvoiceNumber'] ?? '', ['paymentID' => $paymentId]);
        }

        return PaymentResponse::failed('Payment ' . $status, $data);
    }

    public function validateCallback(array $data): bool
    {
        return !empty($data['paymentID']) && !empty($data['status']);
    }
}