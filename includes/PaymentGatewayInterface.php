<?php
/**
 * Payment Gateway Interface
 * Defines the contract for all payment gateway implementations
 */

declare(strict_types=1);

namespace PaymentGateway;

interface PaymentGatewayInterface
{
    public function getName(): string;
    public function getSlug(): string;
    public function isSandbox(): bool;
    public function setSandbox(bool $sandbox): void;

    public function initiatePayment(array $data): PaymentResponse;
    public function verifyPayment(string $transactionId, array $params = []): PaymentResponse;
    public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse;
    public function getPaymentStatus(string $transactionId): PaymentResponse;
    public function processCallback(array $data): PaymentResponse;
    public function validateCallback(array $data): bool;

    public function getSupportedMethods(): array;
    public function getMethodName(string $methodCode): string;
    public function getMethodLogo(string $methodCode): string;
}

class PaymentResponse
{
    public function __construct(
        public bool $success,
        public string $message,
        public array $data = [],
        public ?string $redirectUrl = null,
        public ?string $transactionId = null,
        public ?string $gatewayTransactionId = null,
        public ?string $status = null,
        public array $rawResponse = []
    ) {}

    public static function success(string $message, array $data = [], ?string $redirectUrl = null, ?string $transactionId = null, ?string $gatewayTransactionId = null): self
    {
        return new self(true, $message, $data, $redirectUrl, $transactionId, $gatewayTransactionId, 'success');
    }

    public static function pending(string $message, array $data = [], ?string $redirectUrl = null, ?string $transactionId = null): self
    {
        return new self(true, $message, $data, $redirectUrl, $transactionId, null, 'pending');
    }

    public static function failed(string $message, array $data = [], array $rawResponse = []): self
    {
        return new self(false, $message, $data, null, null, null, 'failed', $rawResponse);
    }

    public static function error(string $message, array $data = [], array $rawResponse = []): self
    {
        return new self(false, $message, $data, null, null, null, 'error', $rawResponse);
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
            'redirect_url' => $this->redirectUrl,
            'transaction_id' => $this->transactionId,
            'gateway_transaction_id' => $this->gatewayTransactionId,
            'status' => $this->status,
            'raw_response' => $this->rawResponse,
        ];
    }
}

abstract class BasePaymentGateway implements PaymentGatewayInterface
{
    protected string $name;
    protected string $slug;
    protected bool $sandbox = true;
    protected array $config = [];
    protected array $supportedMethods = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->sandbox = $config['is_sandbox'] ?? true;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    public function setSandbox(bool $sandbox): void
    {
        $this->sandbox = $sandbox;
    }

    public function getSupportedMethods(): array
    {
        return $this->supportedMethods;
    }

    public function getMethodName(string $methodCode): string
    {
        $names = [
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'card' => 'Credit/Debit Card',
            'visa' => 'Visa',
            'mastercard' => 'Mastercard',
            'bank' => 'Online Banking',
            'upay' => 'Upay',
            'surecash' => 'SureCash',
            'mcash' => 'MCash',
        ];
        return $names[$methodCode] ?? ucfirst($methodCode);
    }

    public function getMethodLogo(string $methodCode): string
    {
        return asset("images/gateways/{$methodCode}.png");
    }

    protected function makeRequest(string $method, string $url, array $data = [], array $headers = []): array
    {
        $ch = curl_init();
        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: PaymentGateway/1.0',
        ];

        // A Content-Type supplied by the caller replaces the default one.
        $isForm = false;
        foreach ($headers as $h) {
            if (stripos($h, 'Content-Type:') === 0) {
                $defaultHeaders = array_values(array_filter(
                    $defaultHeaders,
                    static fn(string $d): bool => stripos($d, 'Content-Type:') !== 0
                ));
                $isForm = stripos($h, 'application/x-www-form-urlencoded') !== false;
            }
        }

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array_merge($defaultHeaders, $headers),
        ];

        if (strtoupper($method) === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $isForm ? http_build_query($data) : json_encode($data);
        } elseif (strtoupper($method) === 'GET' && !empty($data)) {
            $options[CURLOPT_URL] .= '?' . http_build_query($data);
        }

        curl_setopt_array($ch, $options);

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $executionTime = microtime(true) - $startTime;

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            Logger::gateway($this->slug, "cURL error: {$error}", ['url' => $url, 'method' => $method]);
            throw new \RuntimeException("Gateway request failed: {$error}");
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Logger::gateway($this->slug, "Invalid JSON response", ['response' => $response]);
            throw new \RuntimeException('Invalid gateway response');
        }

        return [
            'code' => $httpCode,
            'data' => $decoded,
            'execution_time' => $executionTime,
        ];
    }

    abstract public function initiatePayment(array $data): PaymentResponse;
    abstract public function verifyPayment(string $transactionId, array $params = []): PaymentResponse;
    abstract public function refundPayment(string $transactionId, float $amount, string $reason = ''): PaymentResponse;
    abstract public function getPaymentStatus(string $transactionId): PaymentResponse;
    abstract public function processCallback(array $data): PaymentResponse;
    abstract public function validateCallback(array $data): bool;
}