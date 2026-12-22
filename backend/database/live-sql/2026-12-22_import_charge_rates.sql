-- Machine Imports: transport and port charges convert at the rate of the day they were paid.
-- Run AFTER 2026-12-22_machine_imports.sql. Safe to run more than once.

SET @db = DATABASE();

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'import_orders' AND COLUMN_NAME = 'transport_rate') = 0,
  'ALTER TABLE `import_orders` ADD COLUMN `transport_rate` DECIMAL(12,6) NULL AFTER `transport_amount_inr`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'import_orders' AND COLUMN_NAME = 'port_rate') = 0,
  'ALTER TABLE `import_orders` ADD COLUMN `port_rate` DECIMAL(12,6) NULL AFTER `port_charge_inr`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_22_130000_add_charge_rates_to_import_orders', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_22_130000_add_charge_rates_to_import_orders');
