-- =====================================================================
-- Live database update — 2026-12-22
--   Products: machine specifications (Type, Size, Pump, Motor, Body …)
--
-- Adds one nullable column to `products`. Safe to run more than once.
-- Take a backup (phpMyAdmin → Export) first. Skip this file if you can
-- run `php artisan migrate` on the server instead.
-- =====================================================================

-- 1. The column (only if it isn't there yet)
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'specifications');
SET @sql := IF(@has = 0,
  'ALTER TABLE `products` ADD COLUMN `specifications` LONGTEXT NULL AFTER `description`',
  'SELECT ''specifications column already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Record the migration so `php artisan migrate` never tries it again
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_22_100000_add_specifications_to_products_table', (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_22_100000_add_specifications_to_products_table');

-- 3. Check: should list the column once
SHOW COLUMNS FROM `products` LIKE 'specifications';
