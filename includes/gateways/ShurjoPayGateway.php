<?php
/**
 * ShurjoPay Payment Gateway Implementation
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Logger;

class ShurjoPayGateway extends BasePaymentGateway
{
    private ?string $token = null;
    private int $tokenExpiry = 0;

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->name = 'ShurjoPay';
        $this->slug = 'shurjopay';
        $this->supportedMethods = ['bkash', 'nagad', 'rocket', 'card', 'bank'];
    }

    private function getBaseUrl(): string
    {
        return $this->sandbox
            ? ($this->config['sandbox_url'] ?? 'https://sandbox.shurjopay.com.bd')
            : ($this->config['live_url'] ?? 'https://shurjopay.com.bd');
    }

    private function getAuthToken(): string
    {
        if ($this->token && time() < $this->tokenExpiry - 60) {
            return $this->token;
        }

        $username = $this->config['username'] ?? '';
        $password = $this->config['password'] ?? '';

        if (empty($username) || empty($password)) {
            throw new \RuntimeException('ShurjoPay credentials not configured');
        }

        $url = $this->getBaseUrl() . '/api/token';
        $data = ['username' => $username, 'password' => $password];

        $result = $this->makeRequest('POST', $url, $data);

        if ($result['code'] !== 200 || empty($result['data']['token'])) {
            throw new \RuntimeException('Failed to obtain ShurjoPay token');
        }

        $this->token = $result['data']['token'];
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
            'prefix' => $this->config['prefix'] ?? 'SP',
            'return_url' => $data['success_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=shurjopay&status=success'),
            'cancel_url' => $data['cancel_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=shurjopay&status=cancelled'),
            'ipn_url' => $data['ipn_url'] ?? (APP_URL . '/api/payment/webhook.php?gateway=shurjopay'),
            'amount' => (float)$data['amount'],
            'currency' => $data['currency'],
            'order_id' => $data['tran_id'],
            'customer_name' => $data['cus_name'],
            'customer_email' => $data['cus_email'],
            'customer_phone' => $data['cus_phone'],
            'customer_address' => $data['cus_address'] ?? '',
            'customer_city' => $data['cus_city'] ?? 'Dhaka',
            'client_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ];

        $url = $this->getBaseUrl() . '/api/checkout';
        $headers = ['Authorization: Bearer ' . $token];

        Logger::gateway($this->slug, 'Initiating payment', ['order_id' => $data['tran_id']]);

        try {
            $result = $this->makeRequest('POST', $url, $postData, $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Gateway returned error', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['status'] ?? '') === 'success' && !empty($response['checkout_url'])) {
                return PaymentResponse::pending('Payment initiated', [], $response['checkout_url'], $data['tran_id']);
            }

            return PaymentResponse::failed($response['message'] ?? 'Payment initiation failed', [], $response);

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

        $url = $this->getBaseUrl() . '/api/verification';
        $headers = ['Authorization: Bearer ' . $token];
        $postData = ['order_id' => $transactionId];

        Logger::gateway($this->slug, 'Verifying payment', ['order_id' => $transactionId]);

        try {
            $result = $this->makeRequest('POST', $url, $postData, $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Validation request failed', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['status'] ?? '') === 'success' && ($response['data']['transaction_status'] ?? '') === 'Success') {
                $txnData = $response['data'];
                return PaymentResponse::success('Payment verified successfully', [
                    'amount' => (float)($txnData['amount'] ?? 0),
                    'currency' => $txnData['currency'] ?? 'BDT',
                    'payment_method' => $txnData['method'] ?? '',
                    'bank_tran_id' => $txnData['sp_transaction_id'] ?? '',
                ], null, $transactionId, $txnData['sp_transaction_id'] ?? '');
            }

            return PaymentResponse::failed('Payment validation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment verification exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Verification failed: ' . $e->getMessage());
        }
    }

    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse
    {
        return PaymentResponse::error('Refund not implemented for ShurjoPay yet');
    }

    public function getPaymentStatus(string $transactionId): PaymentResponse
    {
        return $this->verifyPayment($transactionId);
    }

    public function processCallback(array $data): PaymentResponse
    {
        $orderId = $data['order_id'] ?? '';
        $txnStatus = $data['transaction_status'] ?? '';

        Logger::gateway($this->slug, 'Processing callback', ['order_id' => $orderId, 'status' => $txnStatus]);

        if (strtolower($txnStatus) === 'success') {
            return $this->verifyPayment($orderId);
        }

        return PaymentResponse::failed('Payment ' . $txnStatus, $data);
    }

    public function validateCallback(array $data): bool
    {
        return !empty($data['order_id']) && !empty($data['transaction_status']);
    }
}