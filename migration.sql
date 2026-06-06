-- ============================================================
--  BarMS Pro — Phase 4 Migration
--  Run this ONCE on your database after backing up
--  Safe to run multiple times (uses IF NOT EXISTS / IF EXISTS)
-- ============================================================

-- Task 77: Add client_uuid to sales (idempotent sync)
ALTER TABLE `sales`
  ADD COLUMN IF NOT EXISTS `client_uuid` CHAR(36) NULL UNIQUE AFTER `id`,
  ADD COLUMN IF NOT EXISTS `sync_status` ENUM('synced','pending','conflict') NOT NULL DEFAULT 'synced' AFTER `client_uuid`,
  ADD COLUMN IF NOT EXISTS `client_created_at` DATETIME NULL AFTER `sale_time`;

-- Task 80: Add client_uuid to expenses
ALTER TABLE `expenses`
  ADD COLUMN IF NOT EXISTS `client_uuid` CHAR(36) NULL UNIQUE AFTER `id`;

-- Task 81: Add updated_at to products
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Task 82: Add last_login and login_attempts to users
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `last_login` TIMESTAMP NULL AFTER `active`,
  ADD COLUMN IF NOT EXISTS `login_attempts` INT NOT NULL DEFAULT 0 AFTER `last_login`;

-- Task 83: Add performance indexes
ALTER TABLE `sales`
  ADD INDEX IF NOT EXISTS `idx_sale_date` (`sale_date`),
  ADD INDEX IF NOT EXISTS `idx_sync_status` (`sync_status`),
  ADD INDEX IF NOT EXISTS `idx_client_uuid` (`client_uuid`);

ALTER TABLE `products`
  ADD INDEX IF NOT EXISTS `idx_updated_at` (`updated_at`);

-- Task 107: Add endpoint to list conflict sales
-- (handled in PHP, no schema change needed)

SELECT 'Migration complete!' AS status;
