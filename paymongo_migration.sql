-- ============================================================
--  PayMongo Migration
--  Compatible with MySQL 5.6+ / MariaDB (XAMPP default)
--
--  HOW TO RUN IN phpMyAdmin:
--    1. Open phpMyAdmin → select database "resort_2_0"
--    2. Click the "SQL" tab at the top
--    3. Paste everything below and click "Go"
-- ============================================================

ALTER TABLE `payments`
    ADD COLUMN `paymongo_link_id`    VARCHAR(100) NULL DEFAULT NULL COMMENT 'PayMongo Payment Link ID (link_xxxxx)',
    ADD COLUMN `paymongo_reference`  VARCHAR(100) NULL DEFAULT NULL COMMENT 'PayMongo human-readable reference number',
    ADD COLUMN `paymongo_payment_id` VARCHAR(100) NULL DEFAULT NULL COMMENT 'PayMongo Payment object ID returned on success',
    ADD COLUMN `paymongo_intent_id`  VARCHAR(100) NULL DEFAULT NULL COMMENT 'PayMongo Payment Intent ID (for direct intent flow)';

ALTER TABLE `payments`
    ADD INDEX `idx_paymongo_link_id` (`paymongo_link_id`);
