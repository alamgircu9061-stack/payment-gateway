<?php
/**
 * aamarPay Payment Gateway Implementation
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Logger;

class AamarPayGateway extends BasePaymentGateway
{
    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->name = 'aamarPay';
        $this->slug = 'aamarpay';
        $this->supportedMethods = ['bkash', 'nagad', 'rocket', 'card', 'bank'];
    }

    private function getBaseUrl(): string
    {
        return $this->sandbox
            ? ($this->config['sandbox_url'] ?? 'https://sandbox.aamarpay.com')
            : ($this->config['live_url'] ?? 'https://www.aamarpay.com');
    }

    private function getValidationUrl(): string
    {
        return $this->config['validation_url'] ?? ($this->sandbox
            ? 'https://sandbox.aamarpay.com/api/v1/trxcheck/request.php'
            : 'https://www.aamarpay.com/api/v1/trxcheck/request.php');
    }

    public function initiatePayment(array $data): PaymentResponse
    {
        $storeId = $this->config['store_id'] ?? '';
        $signatureKey = $this->config['signature_key'] ?? '';

        if (empty($storeId) || empty($signatureKey)) {
            return PaymentResponse::error('aamarPay credentials not configured');
        }

        $postData = [
            'store_id' => $storeId,
            'signature_key' => $signatureKey,
            'amount' => (float)$data['amount'],
            'currency' => $data['currency'],
            'tran_id' => $data['tran_id'],
            'cus_name' => $data['cus_name'],
            'cus_email' => $data['cus_email'],
            'cus_phone' => $data['cus_phone'],
            'cus_add1' => $data['cus_address'] ?? '',
            'cus_city' => $data['cus_city'] ?? 'Dhaka',
            'cus_state' => $data['cus_state'] ?? 'Dhaka',
            'cus_postcode' => $data['cus_postcode'] ?? '1000',
            'cus_country' => $data['cus_country'] ?? 'Bangladesh',
            'success_url' => $data['success_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=aamarpay&status=success'),
            'fail_url' => $data['fail_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=aamarpay&status=failed'),
            'cancel_url' => $data['cancel_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=aamarpay&status=cancelled'),
            'ipn_url' => $data['ipn_url'] ?? (APP_URL . '/api/payment/webhook.php?gateway=aamarpay'),
            'product_name' => $data['product_name'] ?? 'Order Payment',
            'product_category' => $data['product_category'] ?? 'General',
            'payment_method' => $data['payment_method'] ?? '',
        ];

        $url = $this->getBaseUrl() . '/jsonpost.php';

        Logger::gateway($this->slug, 'Initiating payment', ['tran_id' => $data['tran_id']]);

        try {
            $result = $this->makeRequest('POST', $url, $postData);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Gateway returned error', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['result'] ?? '') === 'true' && !empty($response['payment_url'])) {
                return PaymentResponse::pending(
                    'Payment initiated',
                    [],
                    $response['payment_url'],
                    $data['tran_id']
                );
            }

            return PaymentResponse::failed($response['msg'] ?? 'Payment initiation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment initiation exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Payment initiation failed: ' . $e->getMessage());
        }
    }

    public function verifyPayment(string $transactionId, array $params = []): PaymentResponse
    {
        $storeId = $this->config['store_id'] ?? '';
        $signatureKey = $this->config['signature_key'] ?? '';

        if (empty($storeId) || empty($signatureKey)) {
            return PaymentResponse::error('aamarPay credentials not configured');
        }

        $requestId = $params['request_id'] ?? ($params['tran_id'] ?? $transactionId);

        $url = $this->getValidationUrl();
        $postData = [
            'store_id' => $storeId,
            'signature_key' => $signatureKey,
            'request_id' => $requestId,
            'type' => 'json',
        ];

        Logger::gateway($this->slug, 'Verifying payment', ['tran_id' => $transactionId]);

        try {
            $result = $this->makeRequest('POST', $url, $postData);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Validation request failed', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['payment_status'] ?? '') === 'Successful') {
                return PaymentResponse::success('Payment verified successfully', [
                    'amount' => (float)($response['amount'] ?? 0),
                    'currency' => $response['currency'] ?? 'BDT',
                    'payment_method' => $response['payment_method'] ?? '',
                    'bank_tran_id' => $response['mer_txnid'] ?? '',
                ], null, $transactionId, $response['mer_txnid'] ?? '');
            }

            return PaymentResponse::failed('Payment validation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment verification exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Verification failed: ' . $e->getMessage());
        }
    }

    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse
    {
        return PaymentResponse::error('Refund not implemented for aamarPay yet');
    }

    public function getPaymentStatus(string $transactionId): PaymentResponse
    {
        return $this->verifyPayment($transactionId);
    }

    public function processCallback(array $data): PaymentResponse
    {
        $status = strtolower($data['payment_status'] ?? '');
        $tranId = $data['mer_txnid'] ?? $data['tran_id'] ?? '';

        Logger::gateway($this->slug, 'Processing callback', ['tran_id' => $tranId, 'status' => $status]);

        if ($status === 'successful') {
            return $this->verifyPayment($tranId, ['request_id' => $tranId]);
        }

        return PaymentResponse::failed('Payment ' . $status, $data);
    }

    public function validateCallback(array $data): bool
    {
        return !empty($data['mer_txnid']) && !empty($data['payment_status']);
    }
}