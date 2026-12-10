# Payment Gateway System

A complete, secure, and production-ready online payment gateway system for Bangladesh with support for bKash, Nagad, Visa, Mastercard, and Online Banking.

## Features

### Payment Methods
- **bKash** - Mobile Financial Service (via SSLCOMMERZ, aamarPay, ShurjoPay, or Direct API)
- **Nagad** - Mobile Financial Service (via SSLCOMMERZ, aamarPay, ShurjoPay, or Direct API)
- **Rocket** - Mobile Financial Service
- **Visa/Mastercard** - Credit & Debit Cards
- **Online Banking** - Internet Banking via major Bangladesh banks
- **Other Methods** - Upay, SureCash, MCash

### Payment Gateways
- **SSLCOMMERZ** (Primary - Bangladesh's leading gateway)
- **aamarPay** 
- **ShurjoPay**
- **Direct bKash API** (Tokenized)
- **Direct Nagad API**

### Core Functionality
- Secure checkout with payment method selection
- Server-side payment verification (never trust browser redirects)
- Idempotency protection against duplicate payments
- Webhook/callback handling with signature verification
- Sandbox/Live mode separation
- Complete transaction lifecycle management

### Admin Dashboard
- Transaction management with search, filter, pagination
- Order management
- Customer management
- Payment gateway configuration
- Refund processing
- Revenue reports (daily/monthly/yearly)
- Export to CSV
- Payment logs for debugging

### Customer Dashboard
- Payment history with filters
- Transaction details
- Receipt download (PDF/HTML)
- Refund requests

### Security
- HTTPS/SSL enforcement
- CSRF protection on all forms
- XSS protection with output encoding
- SQL injection prevention via prepared statements
- Password hashing with Argon2ID
- Rate limiting on auth endpoints
- Secure API credential storage
- Webhook signature verification
- Idempotency keys for payment requests
- No storage of sensitive card data

## Requirements

- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.2+
- XAMPP / Apache / Nginx
- Composer (for dependencies)
- cURL extension
- OpenSSL extension
- JSON extension
- PDO MySQL extension

## Installation

### 1. Clone/Extract to XAMPP htdocs
```bash
# Place in C:\xampp\htdocs\payment-gateway
```

### 2. Create Database
```sql
-- Login to MySQL
mysql -u root -p

-- Create database
CREATE DATABASE payment_gateway CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Import schema
mysql -u root -p payment_gateway < sql/schema.sql
```

### 3. Configure Environment
Copy `config/config.local.php.example` to `config/config.local.php` and update:

```php
<?php
// Database
putenv('DB_HOST=localhost');
putenv('DB_PORT=3306');
putenv('DB_NAME=payment_gateway');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Application
putenv('APP_ENV=development');
putenv('APP_URL=http://localhost/payment-gateway');

// Email (configure for production)
putenv('MAIL_HOST=smtp.gmail.com');
putenv('MAIL_PORT=587');
putenv('MAIL_USERNAME=your-email@gmail.com');
putenv('MAIL_PASSWORD=your-app-password');
putenv('MAIL_FROM_EMAIL=noreply@yourdomain.com');
putenv('MAIL_FROM_NAME=Payment Gateway');
```

### 4. Set Permissions
```bash
# Windows (run as Administrator)
icacls "C:\xampp\htdocs\payment-gateway\logs" /grant "Everyone:(OI)(CI)F"
icacls "C:\xampp\htdocs\payment-gateway\cache" /grant "Everyone:(OI)(CI)F"
icacls "C:\xampp\htdocs\payment-gateway\uploads" /grant "Everyone:(OI)(CI)F"
```

### 5. Configure SSLCOMMERZ (Sandbox)
1. Register at [SSLCOMMERZ Sandbox](https://sandbox.sslcommerz.com)
2. Get Store ID and Store Password
3. Go to Admin Dashboard → Gateways → SSLCOMMERZ
4. Enter credentials and enable

### 6. Access the System
- **Home**: http://localhost/payment-gateway
- **Admin**: http://localhost/payment-gateway/admin/dashboard.php
  - Default: `admin` / `admin123` (CHANGE IMMEDIATELY!)
- **Customer**: http://localhost/payment-gateway/login.php

## Project Structure

```
payment-gateway/
├── admin/                 # Admin dashboard
│   ├── api/              # Admin API endpoints
│   ├── dashboard.php     # Main dashboard
│   ├── transactions.php  # Transaction management
│   ├── orders.php        # Order management
│   ├── customers.php     # Customer management
│   ├── gateways.php      # Gateway configuration
│   ├── refunds.php       # Refund management
│   └── settings.php      # System settings
├── customer/             # Customer dashboard
│   ├── dashboard.php     # Customer home
│   ├── history.php       # Payment history
│   ├── transaction.php   # Transaction details
│   └── receipt.php       # Receipt generation
├── api/                  # Public API endpoints
│   └── payment/
│       ├── callback.php  # Gateway callbacks
│       └── webhook.php   # Gateway webhooks
├── payment/              # Payment result pages
│   ├── success.php
│   ├── failed.php
│   └── cancelled.php
├── includes/             # Core classes
│   ├── bootstrap.php     # Application bootstrap
│   ├── Database.php      # Database connection
│   ├── Security.php      # Security utilities
│   ├── Session.php       # Session management
│   ├── Logger.php        # Logging
│   ├── TransactionService.php # Payment processing
│   ├── PaymentGatewayInterface.php # Gateway abstraction
│   └── gateways/         # Gateway implementations
│       ├── SSLCommerzGateway.php
│       ├── AamarPayGateway.php
│       ├── ShurjoPayGateway.php
│       ├── BkashGateway.php
│       └── NagadGateway.php
├── config/               # Configuration
│   ├── config.php        # Main config
│   └── config.local.php  # Local overrides (create this)
├── assets/               # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── logs/                 # Application logs
├── cache/                # Cache files
├── sql/
│   └── schema.sql        # Database schema
├── index.php             # Home page
├── checkout.php          # Checkout page
├── login.php             # Login
├── register.php          # Registration
├── logout.php            # Logout
└── README.md
```

## Configuration

### Payment Gateway Setup

#### SSLCOMMERZ (Recommended)
1. Create account at SSLCOMMERZ
2. Get Store ID and Store Password
3. In Admin → Gateways → SSLCOMMERZ:
   - Store ID: `your_store_id`
   - Store Password: `your_store_password`
   - Enable Sandbox for testing
   - Save and test

#### aamarPay
1. Register at aamarPay
2. Get Store ID and Signature Key
3. Configure in Admin → Gateways → aamarPay

#### ShurjoPay
1. Register at ShurjoPay
2. Get Username, Password, and Prefix
3. Configure in Admin → Gateways → ShurjoPay

#### Direct bKash API
1. Apply for bKash merchant account
2. Get App Key, App Secret, Username, Password
3. Configure in Admin → Gateways → bKash Direct

#### Direct Nagad API
1. Apply for Nagad merchant account
2. Get Merchant ID, Private Key, Public Key
3. Configure in Admin → Gateways → Nagad Direct

### Switching to Production
1. Change `APP_ENV=production` in config.local.php
2. Update gateway configurations to use live URLs
3. Disable sandbox mode for each gateway
4. Set `SESSION_SECURE=true` and `ENABLE_SSL=true`
5. Configure proper email settings
6. Set up HTTPS/SSL certificate
7. Update `APP_URL` to your production domain

## Testing

### Sandbox Testing (SSLCOMMERZ)
1. Use sandbox credentials in gateway config
2. Enable sandbox mode
3. Test with SSLCOMMERZ test cards:
   - Success: 4111 1111 1111 1111 (any future date, any CVV)
   - Failure: 4000 0000 0000 0002
4. Check transaction logs in Admin → Transactions

### Test Checklist
- [ ] Successful payment flow
- [ ] Failed payment handling
- [ ] Cancelled payment handling
- [ ] Webhook processing
- [ ] Refund processing
- [ ] Duplicate payment prevention
- [ ] Receipt generation
- [ ] Admin dashboard reports

## Security Checklist

- [ ] Change default admin password immediately
- [ ] Use strong database password
- [ ] Enable HTTPS in production
- [ ] Configure proper email for notifications
- [ ] Set up log rotation
- [ ] Restrict admin access by IP if possible
- [ ] Enable two-factor authentication for admin
- [ ] Regular security updates
- [ ] Monitor payment logs for anomalies

## API Endpoints

### Payment Callbacks
- `GET/POST /api/payment/callback.php?gateway={gateway}&status={status}`
- Handles browser redirects from payment gateways

### Payment Webhooks
- `POST /api/payment/webhook.php?gateway={gateway}`
- Handles server-to-server notifications

### Admin APIs
- `POST /admin/api/transaction_logs.php?id={id}` - Get transaction logs
- `POST /admin/api/order_update_status.php` - Update order status
- `POST /admin/api/refund_create.php` - Create refund request
- `POST /admin/api/refund_reject.php` - Reject refund
- `POST /admin/api/refund_process.php?id={id}` - Process refund
- `POST /admin/api/customer_update_status.php` - Update customer status
- `GET /admin/api/clear_cache.php` - Clear cache
- `GET /admin/api/clear_logs.php` - Clear old logs
- `POST /admin/api/reset_data.php` - Reset all data (super admin only)

## Database Schema

Key tables:
- `payment_gateways` - Gateway configurations
- `customers` - Customer accounts
- `orders` - Orders
- `order_items` - Order line items
- `transactions` - Payment transactions
- `payment_logs` - Gateway request/response logs
- `refunds` - Refund requests
- `admins` - Admin users
- `admin_sessions` - Admin sessions
- `settings` - System settings
- `webhook_events` - Incoming webhook events

## Extending the System

### Adding a New Payment Gateway
1. Create new class in `includes/gateways/` extending `BasePaymentGateway`
2. Implement all abstract methods
3. Register in `GatewayFactory::getGatewayClass()`
4. Add to database via Admin → Gateways or SQL

### Custom Payment Methods
1. Add method code to gateway's `supportedMethods`
2. Update UI to display method logo/name
3. Handle method-specific logic in gateway implementation

## Troubleshooting

### Common Issues

**Payment not verifying**
- Check gateway credentials
- Verify callback/webhook URLs are accessible
- Check payment logs in Admin → Transactions → View Logs

**Database connection failed**
- Verify DB credentials in config.local.php
- Ensure MySQL is running
- Check database exists and user has permissions

**Session issues**
- Check `session.save_path` is writable
- Verify `SESSION_SECURE` matches HTTPS status
- Clear browser cookies

**Email not sending**
- Configure SMTP settings in Admin → Settings
- Check mail logs
- Verify SMTP credentials

### Logs
- Application logs: `logs/app-YYYY-MM-DD.log`
- Payment logs: Admin → Transactions → View Logs
- Webhook events: Admin → Transactions → Webhook Events

## License

This project is for educational and commercial use. Modify as needed for your requirements.

## Support

For issues and questions:
- Check payment logs first
- Verify gateway configurations
- Review error messages in logs
- Ensure all requirements are met

## Version History

- **1.0.0** - Initial release with SSLCOMMERZ, aamarPay, ShurjoPay, bKash, Nagad support
---

## Changelog (review fixes)

- `includes/bootstrap.php`: loads `PaymentGatewayInterface.php` and all gateway classes from the lowercase `gateways/` folder; adds global `class_alias()` so pages can use `TransactionService`, `Auth`, `Logger`, etc. without `use` statements.
- `login.php`: admins (`admins` table) can now sign in; redirect target is restricted to same-site paths.
- `sql/schema.sql`: default admin now has a real Argon2id hash (`admin123`). **Change it after first login.**
- `TransactionService::processCallback()`: payments are confirmed server-to-server (`verifyPayment`) with an amount check before being marked paid. Webhooks store the correct `gateway_id`.
- `Logger`: sensitive keys (tokens, secrets, passwords, signatures, auth headers) are masked in logs.
- `admin/api/clear_cache.php`, `clear_logs.php`: POST + CSRF only. `reset_data.php`: disabled in production, FK-safe truncation.
- Fixed fatal errors on checkout/payment start (`GatewayFactory::getAllGateways()` / `getGatewayConfigs()` were missing).
- Flash messages were blank (read twice, deleted on first read): `Session::flash()` fixed, `flash_alerts()` helper added.
- Refunds: POST + CSRF only, correct route, partial vs full refund handling, no double refunds, order marked refunded only when fully refunded.
- Order status form now sends the CSRF token.
- New `customer/new_payment.php` page so customers can create an order and reach checkout.
- `admin/gateways.php`: saving a gateway no longer wipes stored secrets/other settings.
- `sql/fix_existing_database.sql`: migration for databases created from the old schema.
