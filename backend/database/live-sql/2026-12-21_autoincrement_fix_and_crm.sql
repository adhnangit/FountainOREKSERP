-- =====================================================================
-- Live database update — 2026-12-21
--   Part 1: restore AUTO_INCREMENT on tables that lost it in an import
--   Part 2: CRM module (tables, default lookups, permissions)
--
-- Safe to run more than once. Take a backup (phpMyAdmin → Export) first.
-- Skip all of this if you can run `php artisan migrate` on the server
-- instead — except Part 1, which migrate does NOT fix.
-- =====================================================================

-- ---------------------------------------------------------------------
-- PART 1 · AUTO_INCREMENT fix
-- Step 1a: see which tables need it (run this first, read the list):
--
--   SELECT TABLE_NAME FROM information_schema.COLUMNS
--   WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'id'
--     AND COLUMN_KEY = 'PRI' AND DATA_TYPE = 'bigint'
--     AND EXTRA NOT LIKE '%auto_increment%';
--
-- If it returns nothing, skip Part 1. If it lists tables NOT in the block
-- below, add a matching ALTER line for each. (job_batches and sessions use
-- text ids and are correct as they are — ignore them.)
--
-- Step 1b: no table may hold a row with id = 0, or the ALTER renumbers it.
-- Each of these must return 0 (a table that doesn't exist will error — drop
-- that line):
--   SELECT 'suppliers', COUNT(*) FROM suppliers WHERE id = 0
--   UNION ALL SELECT 'supplier_invoices', COUNT(*) FROM supplier_invoices WHERE id = 0
--   UNION ALL SELECT 'supplier_payments', COUNT(*) FROM supplier_payments WHERE id = 0
--   UNION ALL SELECT 'system_settings', COUNT(*) FROM system_settings WHERE id = 0
--   UNION ALL SELECT 'targets', COUNT(*) FROM targets WHERE id = 0
--   UNION ALL SELECT 'tax_rates', COUNT(*) FROM tax_rates WHERE id = 0
--   UNION ALL SELECT 'transfer_items', COUNT(*) FROM transfer_items WHERE id = 0
--   UNION ALL SELECT 'users', COUNT(*) FROM users WHERE id = 0
--   UNION ALL SELECT 'user_sessions', COUNT(*) FROM user_sessions WHERE id = 0
--   UNION ALL SELECT 'work_tasks', COUNT(*) FROM work_tasks WHERE id = 0
--   UNION ALL SELECT 'work_task_categories', COUNT(*) FROM work_task_categories WHERE id = 0
--   UNION ALL SELECT 'work_task_followups', COUNT(*) FROM work_task_followups WHERE id = 0
--   UNION ALL SELECT 'work_task_subtasks', COUNT(*) FROM work_task_subtasks WHERE id = 0;
--
-- Step 1c: the fix. Already-correct tables are unaffected by these lines.
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
ALTER TABLE `suppliers` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `supplier_invoices` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `supplier_payments` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `system_settings` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `targets` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `tax_rates` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `transfer_items` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `users` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `user_sessions` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `work_tasks` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `work_task_categories` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `work_task_followups` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `work_task_subtasks` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
SET FOREIGN_KEY_CHECKS = 1;


-- ---------------------------------------------------------------------
-- PART 2 · CRM module
-- (equivalent of migrations 2026_12_21_100000 and 2026_12_21_100001)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `crm_lookups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(40) NOT NULL,
  `name` varchar(191) NOT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#6366f1',
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_lookups_type_is_active_index` (`type`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_leads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_code` varchar(20) DEFAULT NULL,
  `lead_date` date NOT NULL,
  `customer_name` varchar(191) NOT NULL,
  `business_name` varchar(191) DEFAULT NULL,
  `contact_no` varchar(30) NOT NULL,
  `whatsapp_no` varchar(30) DEFAULT NULL,
  `contact_key` varchar(12) DEFAULT NULL,
  `whatsapp_key` varchar(12) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `business_type` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `lead_source` varchar(100) DEFAULT NULL,
  `source_detail` varchar(191) DEFAULT NULL,
  `machine_type` varchar(20) DEFAULT NULL,
  `interested_model` varchar(191) DEFAULT NULL,
  `expected_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `temperature` varchar(10) NOT NULL DEFAULT 'warm',
  `stage` varchar(30) NOT NULL DEFAULT 'new',
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `brochure_sent_at` datetime DEFAULT NULL,
  `quotation_sent_at` datetime DEFAULT NULL,
  `meeting_at` datetime DEFAULT NULL,
  `meeting_location` varchar(191) DEFAULT NULL,
  `demo_required` tinyint(1) NOT NULL DEFAULT 0,
  `demo_at` datetime DEFAULT NULL,
  `demo_location` varchar(191) DEFAULT NULL,
  `demo_arrangements` text DEFAULT NULL,
  `demo_done_at` datetime DEFAULT NULL,
  `next_followup_at` datetime DEFAULT NULL,
  `last_contacted_at` datetime DEFAULT NULL,
  `won_at` datetime DEFAULT NULL,
  `lost_at` datetime DEFAULT NULL,
  `lost_reason` varchar(191) DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_leads_lead_code_unique` (`lead_code`),
  KEY `crm_leads_assigned_to_foreign` (`assigned_to`),
  KEY `crm_leads_created_by_foreign` (`created_by`),
  KEY `crm_leads_customer_id_foreign` (`customer_id`),
  KEY `crm_leads_contact_key_index` (`contact_key`),
  KEY `crm_leads_whatsapp_key_index` (`whatsapp_key`),
  KEY `crm_leads_district_index` (`district`),
  KEY `crm_leads_lead_source_index` (`lead_source`),
  KEY `crm_leads_machine_type_index` (`machine_type`),
  KEY `crm_leads_stage_index` (`stage`),
  KEY `crm_leads_next_followup_at_index` (`next_followup_at`),
  CONSTRAINT `crm_leads_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_leads_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_leads_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `title` varchar(191) DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `outcome` varchar(60) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `result_notes` text DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_activities_lead_id_foreign` (`lead_id`),
  KEY `crm_activities_assigned_to_foreign` (`assigned_to`),
  KEY `crm_activities_created_by_foreign` (`created_by`),
  KEY `crm_activities_completed_by_foreign` (`completed_by`),
  KEY `crm_activities_scheduled_at_completed_at_index` (`scheduled_at`,`completed_at`),
  CONSTRAINT `crm_activities_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_activities_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_activities_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_activities_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `crm_leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_quotation_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `machine_type` varchar(20) DEFAULT NULL,
  `title` varchar(191) NOT NULL,
  `cover_image` varchar(191) DEFAULT NULL,
  `intro_text` text DEFAULT NULL,
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`items`)),
  `terms_text` text DEFAULT NULL,
  `footer_text` text DEFAULT NULL,
  `validity_days` int(10) unsigned NOT NULL DEFAULT 14,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_quotations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quotation_no` varchar(30) DEFAULT NULL,
  `lead_id` bigint(20) unsigned NOT NULL,
  `template_id` bigint(20) unsigned DEFAULT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date DEFAULT NULL,
  `title` varchar(191) NOT NULL,
  `cover_image` varchar(191) DEFAULT NULL,
  `intro_text` text DEFAULT NULL,
  `terms_text` text DEFAULT NULL,
  `footer_text` text DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `share_token` varchar(48) NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_quotations_share_token_unique` (`share_token`),
  UNIQUE KEY `crm_quotations_quotation_no_unique` (`quotation_no`),
  KEY `crm_quotations_lead_id_foreign` (`lead_id`),
  KEY `crm_quotations_template_id_foreign` (`template_id`),
  KEY `crm_quotations_created_by_foreign` (`created_by`),
  CONSTRAINT `crm_quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_quotations_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `crm_leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_quotations_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `crm_quotation_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_quotation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quotation_id` bigint(20) unsigned NOT NULL,
  `description` varchar(191) NOT NULL,
  `specs` text DEFAULT NULL,
  `image` varchar(191) DEFAULT NULL,
  `qty` decimal(12,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_quotation_items_quotation_id_foreign` (`quotation_id`),
  CONSTRAINT `crm_quotation_items_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `crm_quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `crm_brochures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `machine_type` varchar(20) DEFAULT NULL,
  `file_path` varchar(191) NOT NULL,
  `file_name` varchar(191) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `share_token` varchar(48) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_brochures_share_token_unique` (`share_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default business types and lead sources (only when the table is empty)
INSERT INTO `crm_lookups` (`type`, `name`, `color`, `sort_order`, `is_active`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'business_type' t, 'Retail Shop' n, '#6366f1' c, 0 s, 1 a, NOW() ca, NOW() ua
  UNION ALL SELECT 'business_type', 'Supermarket',       '#6366f1', 1, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Restaurant / Café', '#6366f1', 2, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Hotel',             '#6366f1', 3, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Bakery',            '#6366f1', 4, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Mobile Vendor',     '#6366f1', 5, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Wholesale',         '#6366f1', 6, 1, NOW(), NOW()
  UNION ALL SELECT 'business_type', 'Other',             '#6366f1', 7, 1, NOW(), NOW()
  UNION ALL SELECT 'lead_source',   'Facebook',          '#1877f2', 0, 1, NOW(), NOW()
  UNION ALL SELECT 'lead_source',   'Walk-in',           '#059669', 1, 1, NOW(), NOW()
  UNION ALL SELECT 'lead_source',   'Pettah',            '#d97706', 2, 1, NOW(), NOW()
  UNION ALL SELECT 'lead_source',   'Other Places',      '#64748b', 3, 1, NOW(), NOW()
  UNION ALL SELECT 'lead_source',   'Referral',          '#7c3aed', 4, 1, NOW(), NOW()
) d
WHERE NOT EXISTS (SELECT 1 FROM `crm_lookups`);

-- Permissions
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT p.name, 'web', NOW(), NOW() FROM (
  SELECT 'crm.view' name UNION ALL SELECT 'crm.view_all' UNION ALL SELECT 'crm.manage'
  UNION ALL SELECT 'crm.delete' UNION ALL SELECT 'crm.settings.manage'
) p
WHERE NOT EXISTS (SELECT 1 FROM `permissions` x WHERE x.name = p.name AND x.guard_name = 'web');

-- Grants: super_admin + branch_manager get all five, sales_person gets view + manage
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id
FROM `permissions` p
JOIN `roles` r ON r.guard_name = 'web'
WHERE p.guard_name = 'web'
  AND (
       (r.name IN ('super_admin', 'branch_manager') AND p.name IN ('crm.view','crm.view_all','crm.manage','crm.delete','crm.settings.manage'))
    OR (r.name = 'sales_person' AND p.name IN ('crm.view','crm.manage'))
  );

-- Mark the CRM migrations as run, so a later `php artisan migrate` skips them
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`)
FROM (
  SELECT '2026_12_21_100000_create_crm_tables' migration
  UNION ALL SELECT '2026_12_21_100001_add_crm_permissions'
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);

-- Clear the cached permission list so the new permissions take effect now
DELETE FROM `cache` WHERE `key` LIKE '%spatie.permission.cache%';
