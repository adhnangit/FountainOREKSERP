-- =====================================================================
-- Live database update — 2026-12-22
--   ROLLBACK of the CRM short customer links (2026-12-22_crm_short_links.sql).
--   Customer links go back to https://fountainsystem.oreksglobal.com/q/<token>.
--
-- Safe to run more than once. Take a backup (phpMyAdmin → Export) first.
-- Only needed if the short-links SQL was run on this database.
-- =====================================================================

-- crm_quotations.short_code
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crm_quotations' AND COLUMN_NAME = 'short_code') > 0,
  'ALTER TABLE `crm_quotations` DROP INDEX `crm_quotations_short_code_unique`, DROP COLUMN `short_code`',
  'SELECT ''crm_quotations.short_code already removed'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- crm_brochures.short_code
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crm_brochures' AND COLUMN_NAME = 'short_code') > 0,
  'ALTER TABLE `crm_brochures` DROP INDEX `crm_brochures_short_code_unique`, DROP COLUMN `short_code`',
  'SELECT ''crm_brochures.short_code already removed'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Forget the migration record and the unused setting
DELETE FROM `migrations` WHERE `migration` = '2026_12_22_100000_add_crm_short_codes';
DELETE FROM `system_settings` WHERE `key` = 'crm_public_link_base';
