<?php
/**
 * Application Bootstrap
 * Initializes all core components
 */

declare(strict_types=1);

define('APP_INIT', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/PaymentGatewayInterface.php';   // PaymentResponse, BasePaymentGateway

// Load every gateway implementation (folder name is lowercase "gateways").
// The factory must be loaded after PaymentGatewayInterface.php; gateway classes extend BasePaymentGateway.
require_once __DIR__ . '/gateways/GatewayFactory.php';
foreach (glob(__DIR__ . '/gateways/*Gateway.php') ?: [] as $gatewayFile) {
    require_once $gatewayFile;
}

require_once __DIR__ . '/TransactionService.php';
require_once __DIR__ . '/helpers.php';

// PHP "use" statements only apply to the file they are written in, so pages that
// include this bootstrap could not see the namespaced classes. Aliases make them
// available globally (e.g. new TransactionService(), Auth::logout()).
class_alias(\PaymentGateway\Database::class, 'Database');
class_alias(\PaymentGateway\Security::class, 'Security');
class_alias(\PaymentGateway\RateLimiter::class, 'RateLimiter');
class_alias(\PaymentGateway\Session::class, 'Session');
class_alias(\PaymentGateway\Auth::class, 'Auth');
class_alias(\PaymentGateway\Logger::class, 'Logger');
class_alias(\PaymentGateway\PaymentResponse::class, 'PaymentResponse');
class_alias(\PaymentGateway\TransactionService::class, 'TransactionService');
class_alias(\PaymentGateway\Gateways\GatewayFactory::class, 'GatewayFactory');

Session::start();
Logger::init(LOG_FILE, IS_PRODUCTION ? 400 : 100);
