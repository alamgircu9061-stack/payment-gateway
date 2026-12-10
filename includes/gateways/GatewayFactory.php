<?php
/**
 * Payment Gateway Factory
 * Manages gateway instances and provides unified access
 */

declare(strict_types=1);

namespace PaymentGateway\Gateways;

use PaymentGateway\BasePaymentGateway;
use PaymentGateway\PaymentGatewayInterface;
use PaymentGateway\PaymentResponse;
use PaymentGateway\Database;
use PaymentGateway\Logger;

class GatewayFactory
{
    private static array $instances = [];
    private static array $gatewayConfigs = [];

    public static function init(): void
    {
        $db = Database::getInstance();
        $gateways = $db->fetchAll("SELECT * FROM payment_gateways WHERE is_active = 1 ORDER BY sort_order");

        foreach ($gateways as $gateway) {
            $config = json_decode($gateway['config'] ?? '{}', true) ?? [];
            $config['is_sandbox'] = (bool)$gateway['is_sandbox'];
            self::$gatewayConfigs[$gateway['slug']] = array_merge($config, [
                'id' => $gateway['id'],
                'name' => $gateway['name'],
                'slug' => $gateway['slug'],
                'logo' => $gateway['logo'],
            ]);
        }
    }

    public static function get(string $slug): ?PaymentGatewayInterface
    {
        if (isset(self::$instances[$slug])) {
            return self::$instances[$slug];
        }

        if (!isset(self::$gatewayConfigs[$slug])) {
            return null;
        }

        $config = self::$gatewayConfigs[$slug];
        $className = self::getGatewayClass($slug);

        if (!class_exists($className)) {
            Logger::error("Gateway class not found: {$className}");
            return null;
        }

        self::$instances[$slug] = new $className($config);
        return self::$instances[$slug];
    }

    /**
     * Raw configuration (id, name, slug, credentials...) of every active gateway, keyed by slug.
     */
    public static function getGatewayConfigs(): array
    {
        return self::$gatewayConfigs;
    }

    public static function getDefault(): ?PaymentGatewayInterface
    {
        $defaultSlug = config('default_gateway', 'sslcommerz');
        return self::get($defaultSlug);
    }

    public static function getAll(): array
    {
        $gateways = [];
        foreach (array_keys(self::$gatewayConfigs) as $slug) {
            $gateway = self::get($slug);
            if ($gateway) {
                $gateways[$slug] = [
                    'name' => $gateway->getName(),
                    'slug' => $gateway->getSlug(),
                    'logo' => self::$gatewayConfigs[$slug]['logo'] ?? '',
                    'methods' => $gateway->getSupportedMethods(),
                ];
            }
        }
        return $gateways;
    }

    public static function getActiveGateways(): array
    {
        $gateways = [];
        foreach (array_keys(self::$gatewayConfigs) as $slug) {
            $gateway = self::get($slug);
            if ($gateway && $gateway->isSandbox() === (APP_ENV !== 'production')) {
                $gateways[$slug] = [
                    'name' => $gateway->getName(),
                    'slug' => $gateway->getSlug(),
                    'logo' => self::$gatewayConfigs[$slug]['logo'] ?? '',
                    'methods' => $gateway->getSupportedMethods(),
                ];
            }
        }
        return $gateways;
    }

    public static function getMethodsForGateway(string $slug): array
    {
        $gateway = self::get($slug);
        if (!$gateway) {
            return [];
        }

        $methods = [];
        foreach ($gateway->getSupportedMethods() as $methodCode) {
            $methods[] = [
                'code' => $methodCode,
                'name' => $gateway->getMethodName($methodCode),
                'logo' => $gateway->getMethodLogo($methodCode),
            ];
        }
        return $methods;
    }

    public static function getAllMethods(): array
    {
        $methods = [];
        foreach (self::getActiveGateways() as $slug => $gateway) {
            foreach ($gateway['methods'] as $methodCode) {
                $gw = self::get($slug);
                if ($gw) {
                    $methods[$methodCode] = [
                        'code' => $methodCode,
                        'name' => $gw->getMethodName($methodCode),
                        'logo' => $gw->getMethodLogo($methodCode),
                        'gateway' => $slug,
                        'gateway_name' => $gateway['name'],
                    ];
                }
            }
        }
        return $methods;
    }

    public static function initiatePayment(string $gatewaySlug, array $data): PaymentResponse
    {
        $gateway = self::get($gatewaySlug);
        if (!$gateway) {
            return PaymentResponse::error("Gateway not found: {$gatewaySlug}");
        }

        return $gateway->initiatePayment($data);
    }

    public static function verifyPayment(string $gatewaySlug, string $transactionId, array $params = []): PaymentResponse
    {
        $gateway = self::get($gatewaySlug);
        if (!$gateway) {
            return PaymentResponse::error("Gateway not found: {$gatewaySlug}");
        }

        return $gateway->verifyPayment($transactionId, $params);
    }

    public static function processCallback(string $gatewaySlug, array $data): PaymentResponse
    {
        $gateway = self::get($gatewaySlug);
        if (!$gateway) {
            return PaymentResponse::error("Gateway not found: {$gatewaySlug}");
        }

        return $gateway->processCallback($data);
    }

    private static function getGatewayClass(string $slug): string
    {
        $classes = [
            'sslcommerz' => 'PaymentGateway\\Gateways\\SSLCommerzGateway',
            'aamarpay' => 'PaymentGateway\\Gateways\\AamarPayGateway',
            'shurjopay' => 'PaymentGateway\\Gateways\\ShurjoPayGateway',
            'bkash' => 'PaymentGateway\\Gateways\\BkashGateway',
            'nagad' => 'PaymentGateway\\Gateways\\NagadGateway',
        ];

        return $classes[$slug] ?? "PaymentGateway\\Gateways\\{$slug}Gateway";
    }

    public static function clearCache(): void
    {
        self::$instances = [];
        self::$gatewayConfigs = [];
    }
}