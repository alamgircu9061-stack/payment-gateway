-- Payment Gateway Database Schema
-- MySQL 5.7+ / MariaDB 10.2+
-- Run this file to create all necessary tables

CREATE DATABASE IF NOT EXISTS `payment_gateway` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `payment_gateway`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: payment_gateways
-- Stores payment gateway configurations
-- --------------------------------------------------------
CREATE TABLE `payment_gateways` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_sandbox` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `config` json DEFAULT NULL,
  `supported_methods` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`),
  KEY `idx_active` (`is_active`),
  KEY `idx_sandbox` (`is_sandbox`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: customers
-- Stores customer information
-- --------------------------------------------------------
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_uid` varchar(36) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'Bangladesh',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verification_token` varchar(64) DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `status` enum('active','inactive','banned') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_customer_uid` (`customer_uid`),
  UNIQUE KEY `uk_email` (`email`),
  UNIQUE KEY `uk_phone` (`phone`),
  KEY `idx_status` (`status`),
  KEY `idx_verification_token` (`verification_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: orders
-- Stores order information
-- --------------------------------------------------------
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_uid` varchar(36) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_email` varchar(191) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) NOT NULL DEFAULT 'BDT',
  `status` enum('pending','confirmed','processing','shipped','delivered','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_uid` (`order_uid`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_customer_email` (`customer_email`),
  KEY `idx_customer_phone` (`customer_phone`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: order_items
-- Stores individual items in an order
-- --------------------------------------------------------
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` varchar(100) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: transactions
-- Stores all payment transactions
-- --------------------------------------------------------
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_uid` varchar(36) NOT NULL,
  `order_id` int(11) NOT NULL,
  `gateway_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_email` varchar(191) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) NOT NULL DEFAULT 'BDT',
  `payment_method` varchar(50) NOT NULL,
  `gateway_transaction_id` varchar(100) DEFAULT NULL,
  `gateway_response` json DEFAULT NULL,
  `status` enum('initiated','pending','processing','success','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'initiated',
  `gateway_status` varchar(50) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `failed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `refund_amount` decimal(12,2) DEFAULT NULL,
  `refund_reason` text DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_transaction_uid` (`transaction_uid`),
  UNIQUE KEY `uk_idempotency_key` (`idempotency_key`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_gateway_id` (`gateway_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_customer_email` (`customer_email`),
  KEY `idx_customer_phone` (`customer_phone`),
  KEY `idx_gateway_transaction_id` (`gateway_transaction_id`),
  KEY `idx_status` (`status`),
  KEY `idx_payment_method` (`payment_method`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_paid_at` (`paid_at`),
  CONSTRAINT `fk_transactions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_gateway` FOREIGN KEY (`gateway_id`) REFERENCES `payment_gateways` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: payment_logs
-- Stores detailed payment gateway request/response logs
-- --------------------------------------------------------
CREATE TABLE `payment_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` int(11) NOT NULL,
  `gateway_id` int(11) NOT NULL,
  `request_type` enum('initiate','verify','refund','callback','webhook','status_check') NOT NULL,
  `request_url` varchar(500) DEFAULT NULL,
  `request_method` varchar(10) DEFAULT NULL,
  `request_headers` json DEFAULT NULL,
  `request_body` json DEFAULT NULL,
  `response_code` int(11) DEFAULT NULL,
  `response_headers` json DEFAULT NULL,
  `response_body` json DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `execution_time` decimal(10,4) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_transaction_id` (`transaction_id`),
  KEY `idx_gateway_id` (`gateway_id`),
  KEY `idx_request_type` (`request_type`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_payment_logs_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_logs_gateway` FOREIGN KEY (`gateway_id`) REFERENCES `payment_gateways` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: refunds
-- Stores refund requests and processing
-- --------------------------------------------------------
CREATE TABLE `refunds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `refund_uid` varchar(36) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) NOT NULL DEFAULT 'BDT',
  `reason` text NOT NULL,
  `reason_code` varchar(50) DEFAULT NULL,
  `status` enum('requested','approved','processing','completed','failed','rejected') NOT NULL DEFAULT 'requested',
  `gateway_refund_id` varchar(100) DEFAULT NULL,
  `gateway_response` json DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_refund_uid` (`refund_uid`),
  KEY `idx_transaction_id` (`transaction_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_refunds_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_refunds_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_refunds_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: admins
-- Stores admin users for the dashboard
-- --------------------------------------------------------
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_uid` varchar(36) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','manager','viewer') NOT NULL DEFAULT 'admin',
  `permissions` json DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_secret` varchar(32) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_uid` (`admin_uid`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_status` (`status`),
  KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: admin_sessions
-- Stores admin session data
-- --------------------------------------------------------
CREATE TABLE `admin_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `session_token` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_session_token` (`session_token`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_expires_at` (`expires_at`),
  CONSTRAINT `fk_admin_sessions_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: settings
-- Stores system-wide settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','integer','boolean','json','array') NOT NULL DEFAULT 'string',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: webhook_events
-- Stores incoming webhook events for processing
-- --------------------------------------------------------
CREATE TABLE `webhook_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_uid` varchar(36) NOT NULL,
  `gateway_id` int(11) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `payload` json NOT NULL,
  `headers` json DEFAULT NULL,
  `signature` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_processed` tinyint(1) NOT NULL DEFAULT 0,
  `processing_error` text DEFAULT NULL,
  `retry_count` int(11) NOT NULL DEFAULT 0,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_event_uid` (`event_uid`),
  KEY `idx_gateway_id` (`gateway_id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_is_processed` (`is_processed`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_webhook_events_gateway` FOREIGN KEY (`gateway_id`) REFERENCES `payment_gateways` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Insert Default Data
-- --------------------------------------------------------

-- Default Payment Gateways
INSERT INTO `payment_gateways` (`name`, `slug`, `description`, `logo`, `is_active`, `is_sandbox`, `sort_order`, `config`, `supported_methods`) VALUES
('SSLCOMMERZ', 'sslcommerz', 'SSLCOMMERZ Payment Gateway - Bangladesh\'s leading payment gateway', 'sslcommerz.png', 1, 1, 1, '{"store_id": "", "store_password": "", "sandbox_url": "https://sandbox.sslcommerz.com", "live_url": "https://securepay.sslcommerz.com", "validation_url": "https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php"}', '["bkash", "nagad", "rocket", "card", "bank", "upay", "surecash", "mcash"]'),
('aamarPay', 'aamarpay', 'aamarPay Payment Gateway', 'aamarpay.png', 0, 1, 2, '{"store_id": "", "signature_key": "", "sandbox_url": "https://sandbox.aamarpay.com", "live_url": "https://www.aamarpay.com", "validation_url": "https://sandbox.aamarpay.com/api/v1/trxcheck/request.php"}', '["bkash", "nagad", "rocket", "card", "bank"]'),
('ShurjoPay', 'shurjopay', 'ShurjoPay Payment Gateway', 'shurjopay.png', 0, 1, 3, '{"username": "", "password": "", "prefix": "", "sandbox_url": "https://sandbox.shurjopay.com.bd", "live_url": "https://shurjopay.com.bd"}', '["bkash", "nagad", "rocket", "card", "bank"]'),
('bKash Direct', 'bkash', 'Direct bKash Payment Gateway API', 'bkash.png', 0, 1, 4, '{"app_key": "", "app_secret": "", "username": "", "password": "", "sandbox_url": "https://tokenized.sandbox.bka.sh/v1.2.0-beta", "live_url": "https://tokenized.pay.bka.sh/v1.2.0-beta"}', '["bkash"]'),
('Nagad Direct', 'nagad', 'Direct Nagad Payment Gateway API', 'nagad.png', 0, 1, 5, '{"merchant_id": "", "merchant_private_key": "", "nagad_public_key": "", "sandbox_url": "https://sandbox.mynagad.com:10081", "live_url": "https://api.mynagad.com:10081"}', '["nagad"]');

-- Default Admin User (password: admin123 - change after first login!)
-- Hash is a real Argon2id hash of 'admin123' (m=65536,t=4,p=1). Change it right after first login!
INSERT INTO `admins` (`admin_uid`, `username`, `email`, `password_hash`, `full_name`, `role`, `permissions`) VALUES
(UUID(), 'admin', 'admin@example.com', '$argon2id$v=19$m=65536,t=4,p=1$KBzhU3wI18Z+LWZxF9zyew$JtTlIIe04GqzPUH4apJfWBUB4u8SQva0Tqrst9MklY4', 'System Administrator', 'super_admin', '{"all": true}');

-- Default Settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `is_public`) VALUES
('site_name', 'Payment Gateway System', 'string', 'Site name displayed in headers and emails', 1),
('site_email', 'noreply@example.com', 'string', 'Default from email address', 1),
('site_currency', 'BDT', 'string', 'Default currency code', 1),
('site_timezone', 'Asia/Dhaka', 'string', 'Default timezone', 1),
('default_gateway', 'sslcommerz', 'string', 'Default payment gateway slug', 0),
('maintenance_mode', '0', 'boolean', 'Enable maintenance mode', 0),
('session_lifetime', '7200', 'integer', 'Session lifetime in seconds', 0),
('max_login_attempts', '5', 'integer', 'Maximum login attempts before lockout', 0),
('lockout_duration', '900', 'integer', 'Lockout duration in seconds', 0),
('receipt_prefix', 'RCP', 'string', 'Prefix for receipt numbers', 1),
('order_prefix', 'ORD', 'string', 'Prefix for order numbers', 1),
('transaction_prefix', 'TXN', 'string', 'Prefix for transaction numbers', 1),
('enable_ssl', '1', 'boolean', 'Force HTTPS', 0),
('csrf_token_lifetime', '3600', 'integer', 'CSRF token lifetime in seconds', 0);

COMMIT;