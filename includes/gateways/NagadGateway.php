<?php
/**
 * Nagad Direct Payment Gateway Implementation
 * Uses Nagad Payment API
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Logger;
use PaymentGateway\Security;

class NagadGateway extends BasePaymentGateway
{
    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->name = 'Nagad Direct';
        $this->slug = 'nagad';
        $this->supportedMethods = ['nagad'];
    }

    private function getBaseUrl(): string
    {
        return $this->sandbox
            ? ($this->config['sandbox_url'] ?? 'https://sandbox.mynagad.com:10081')
            : ($this->config['live_url'] ?? 'https://api.mynagad.com:10081');
    }

    private function getMerchantId(): string
    {
        return $this->config['merchant_id'] ?? '';
    }

    private function getPrivateKey(): string
    {
        return $this->config['merchant_private_key'] ?? '';
    }

    private function getPublicKey(): string
    {
        return $this->config['nagad_public_key'] ?? '';
    }

    private function generateSignature(string $data): string
    {
        $privateKey = $this->getPrivateKey();
        if (empty($privateKey)) {
            throw new \RuntimeException('Nagad private key not configured');
        }

        $key = "-----BEGIN PRIVATE KEY-----\n" .
               chunk_split($privateKey, 64, "\n") .
               "-----END PRIVATE KEY-----";

        $privateKeyRes = openssl_get_privatekey($key);
        if (!$privateKeyRes) {
            throw new \RuntimeException('Invalid Nagad private key');
        }

        openssl_sign($data, $signature, $privateKeyRes, OPENSSL_ALGO_SHA256);
        openssl_free_key($privateKeyRes);

        return base64_encode($signature);
    }

    private function verifySignature(string $data, string $signature): bool
    {
        $publicKey = $this->getPublicKey();
        if (empty($publicKey)) {
            return false;
        }

        $key = "-----BEGIN PUBLIC KEY-----\n" .
               chunk_split($publicKey, 64, "\n") .
               "-----END PUBLIC KEY-----";

        $publicKeyRes = openssl_get_publickey($key);
        if (!$publicKeyRes) {
            return false;
        }

        $result = openssl_verify($data, base64_decode($signature), $publicKeyRes, OPENSSL_ALGO_SHA256);
        openssl_free_key($publicKeyRes);

        return $result === 1;
    }

    public function initiatePayment(array $data): PaymentResponse
    {
        $merchantId = $this->getMerchantId();
        if (empty($merchantId)) {
            return PaymentResponse::error('Nagad merchant ID not configured');
        }

        $orderId = $data['tran_id'];
        $amount = (float)$data['amount'];
        $currency = $data['currency'];
        $callbackUrl = $data['success_url'] ?? (APP_URL . '/api/payment/callback.php?gateway=nagad&status=success');

        $payload = [
            'merchantId' => $merchantId,
            'orderId' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'callbackUrl' => $callbackUrl,
        ];

        $jsonPayload = json_encode($payload);
        $signature = $this->generateSignature($jsonPayload);

        $url = $this->getBaseUrl() . '/api/dfs/checkout/v1/checkout';

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-KM-Auth-Token: ' . $signature,
        ];

        Logger::gateway($this->slug, 'Initiating payment', ['orderId' => $orderId]);

        try {
            $result = $this->makeRequest('POST', $url, $payload, $headers);

            if ($result['code'] !== 200 && $result['code'] !== 201) {
                return PaymentResponse::failed('Gateway returned error', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['status'] ?? '') === 'Success' && !empty($response['callBackUrl'])) {
                return PaymentResponse::pending(
                    'Payment initiated',
                    ['paymentReferenceId' => $response['paymentReferenceId'] ?? ''],
                    $response['callBackUrl'],
                    $orderId
                );
            }

            return PaymentResponse::failed($response['message'] ?? 'Payment initiation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment initiation exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Payment initiation failed: ' . $e->getMessage());
        }
    }

    public function verifyPayment(string $transactionId, array $params = []): PaymentResponse
    {
        $merchantId = $this->getMerchantId();
        if (empty($merchantId)) {
            return PaymentResponse::error('Nagad merchant ID not configured');
        }

        $paymentRefId = $params['paymentReferenceId'] ?? $params['payment_reference_id'] ?? '';

        if (empty($paymentRefId)) {
            return PaymentResponse::error('Payment Reference ID required for verification');
        }

        $url = $this->getBaseUrl() . '/api/dfs/checkout/v1/verify/' . $merchantId . '/' . $paymentRefId;

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        Logger::gateway($this->slug, 'Verifying payment', ['paymentReferenceId' => $paymentRefId]);

        try {
            $result = $this->makeRequest('GET', $url, [], $headers);

            if ($result['code'] !== 200) {
                return PaymentResponse::failed('Validation request failed', [], $result['data']);
            }

            $response = $result['data'];

            if (($response['status'] ?? '') === 'Success') {
                return PaymentResponse::success('Payment verified successfully', [
                    'amount' => (float)($response['amount'] ?? 0),
                    'currency' => $response['currency'] ?? 'BDT',
                    'payment_method' => 'nagad',
                    'bank_tran_id' => $response['paymentRefId'] ?? '',
                    'merchant_invoice_number' => $response['orderId'] ?? '',
                ], null, $transactionId, $response['paymentRefId'] ?? '');
            }

            return PaymentResponse::failed('Payment validation failed', [], $response);

        } catch (\Throwable $e) {
            Logger::gateway($this->slug, 'Payment verification exception', ['error' => $e->getMessage()]);
            return PaymentResponse::error('Verification failed: ' . $e->getMessage());
        }
    }

    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse
    {
        return PaymentResponse::error('Refund not implemented for Nagad yet');
    }

    public function getPaymentStatus(string $transactionId): PaymentResponse
    {
        return $this->verifyPayment($transactionId);
    }

    public function processCallback(array $data): PaymentResponse
    {
        $paymentRefId = $data['paymentReferenceId'] ?? $data['payment_reference_id'] ?? '';
        $orderId = $data['orderId'] ?? $data['order_id'] ?? '';
        $status = $data['status'] ?? '';

        Logger::gateway($this->slug, 'Processing callback', [
            'paymentReferenceId' => $paymentRefId,
            'orderId' => $orderId,
            'status' => $status,
        ]);

        if (strtolower($status) === 'success') {
            return $this->verifyPayment($orderId, ['paymentReferenceId' => $paymentRefId]);
        }

        return PaymentResponse::failed('Payment ' . $status, $data);
    }

    public function validateCallback(array $data): bool
    {
        $signature = $_SERVER['HTTP_X_KM_AUTH_TOKEN'] ?? '';
        $payload = json_encode($data);

        if (empty($signature)) {
            return false;
        }

        return $this->verifySignature($payload, $signature);
    }
}