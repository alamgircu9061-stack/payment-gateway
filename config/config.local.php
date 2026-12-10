<?php
/**
 * Local Configuration Example
 * Copy this file to config.local.php and modify for your environment
 * DO NOT COMMIT config.local.php to version control
 */

// Database Configuration
putenv('DB_HOST=localhost');
putenv('DB_PORT=3306');
putenv('DB_NAME=payment_gateway');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Application Environment
putenv('APP_ENV=development'); // development, staging, production
putenv('APP_URL=http://localhost/payment-gateway');

// Email Configuration (configure for production)
putenv('MAIL_HOST=smtp.gmail.com');
putenv('MAIL_PORT=587');
putenv('MAIL_USERNAME=your-email@gmail.com');
putenv('MAIL_PASSWORD=your-app-password');
putenv('MAIL_FROM_EMAIL=noreply@yourdomain.com');
putenv('MAIL_FROM_NAME=Payment Gateway System');

// Security (auto-configured based on APP_ENV)
// putenv('SESSION_SECURE=0'); // Set to 1 in production with HTTPS
// putenv('ENABLE_SSL=0'); // Set to 1 in production