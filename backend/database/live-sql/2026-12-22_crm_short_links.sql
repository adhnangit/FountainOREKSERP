-- =====================================================================
-- Live database update — 2026-12-22
--   CRM short customer links (e.g. https://oreksglobal.com/q/K7P2QXMA)
--   = migration 2026_12_22_100000_add_crm_short_codes
--
-- Safe to run more than once. Take a backup (phpMyAdmin → Export) first.
-- Skip this file if you can run `php artisan migrate` on the server instead.
--
-- Existing quotations / brochures get their short code automatically the
-- first time their link is used — no data update needed here. Links already
-- sent to customers (the long ones) keep working.
-- =====================================================================

-- crm_quotations.short_code
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crm_quotations' AND COLUMN_NAME = 'short_code') = 0,
  'ALTER TABLE `crm_quotations` ADD COLUMN `short_code` VARCHAR(12) NULL AFTER `share_token`, ADD UNIQUE KEY `crm_quotations_short_code_unique` (`short_code`)',
  'SELECT ''crm_quotations.short_code already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- crm_brochures.short_code
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crm_brochures' AND COLUMN_NAME = 'short_code') = 0,
  'ALTER TABLE `crm_brochures` ADD COLUMN `short_code` VARCHAR(12) NULL AFTER `share_token`, ADD UNIQUE KEY `crm_brochures_short_code_unique` (`short_code`)',
  'SELECT ''crm_brochures.short_code already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Mark the migration as run, so a later `php artisan migrate` skips it
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_22_100000_add_crm_short_codes', (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_22_100000_add_crm_short_codes');
