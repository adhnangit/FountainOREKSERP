-- =====================================================================
-- Live database update — 2026-12-22
--   Calendar: multi-day tasks (one task over several days, a step per day)
--
-- Adds two nullable columns to `calendar_events`. Safe to run more than
-- once. Take a backup (phpMyAdmin → Export) first. Skip this file if you
-- can run `php artisan migrate` on the server instead.
-- =====================================================================

-- 1. end_date — the task's last day
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'end_date');
SET @sql := IF(@has = 0,
  'ALTER TABLE `calendar_events` ADD COLUMN `end_date` DATE NULL AFTER `end_at`',
  'SELECT ''end_date already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. steps — the step for each day
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'steps');
SET @sql := IF(@has = 0,
  'ALTER TABLE `calendar_events` ADD COLUMN `steps` LONGTEXT NULL AFTER `end_date`',
  'SELECT ''steps already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Record the migration so `php artisan migrate` never tries it again
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_22_110000_add_multi_day_steps_to_calendar_events_table', (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_22_110000_add_multi_day_steps_to_calendar_events_table');

-- 4. Check: should list end_date and steps
SHOW COLUMNS FROM `calendar_events` WHERE Field IN ('end_date', 'steps');
