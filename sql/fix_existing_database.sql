-- Run this ONLY on a database created from the OLD schema.sql.
-- (A fresh import of the new sql/schema.sql already contains these fixes.)
USE `payment_gateway`;

-- 1. Replace the placeholder admin hash with a real Argon2id hash of 'admin123' (change it after first login!)
UPDATE `admins`
SET `password_hash` = '$argon2id$v=19$m=65536,t=4,p=1$KBzhU3wI18Z+LWZxF9zyew$JtTlIIe04GqzPUH4apJfWBUB4u8SQva0Tqrst9MklY4'
WHERE `email` = 'admin@example.com'
  AND `password_hash` LIKE '%c29tZXNhbHQ%';

-- 2. Transactions stuck as 'partially_refunded' only because a refund was REQUESTED (old behaviour)
--    go back to 'success' when no refund has actually been completed.
UPDATE `transactions` t
SET t.`status` = 'success', t.`refund_amount` = NULL
WHERE t.`status` = 'partially_refunded'
  AND NOT EXISTS (SELECT 1 FROM `refunds` r WHERE r.`transaction_id` = t.`id` AND r.`status` = 'completed');
