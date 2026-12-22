-- =====================================================================
-- Live database update — 2026-12-22
--   Machine Imports module (India → Sri Lanka procurement)
--
-- Adds 6 new tables, 3 permissions and their role grants. Touches no
-- existing table except permissions / role_has_permissions / migrations
-- / cache. Safe to run more than once.
-- Take a backup (phpMyAdmin → Export) first. Skip this file if you can
-- run `php artisan migrate` on the server instead.
-- =====================================================================

-- 1. Companies machines are bought from
CREATE TABLE IF NOT EXISTS `import_suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(191) NOT NULL,
  `contact_person` varchar(191) NULL,
  `phone` varchar(40) NULL,
  `whatsapp` varchar(40) NULL,
  `email` varchar(191) NULL,
  `city` varchar(100) NULL,
  `state` varchar(100) NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `gst_no` varchar(40) NULL,
  `website` varchar(191) NULL,
  `address` text NULL,
  `bank_details` text NULL,
  `notes` text NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  `deleted_at` timestamp NULL,
  KEY `import_suppliers_name_index` (`name`),
  CONSTRAINT `import_suppliers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Import purchase orders (one row carries every step of the process)
CREATE TABLE IF NOT EXISTS `import_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `po_no` varchar(20) NULL,
  `po_at` datetime NOT NULL,
  `supplier_id` bigint unsigned NULL,
  `supplier_ref` varchar(100) NULL,
  `proforma_date` date NULL,
  `stage` varchar(20) NOT NULL DEFAULT 'ordered',
  `cancelled_at` datetime NULL,
  `rate_inr_lkr` decimal(12, 6) NOT NULL DEFAULT '0',
  `rate_date` date NULL,
  `rate_source` varchar(20) NOT NULL DEFAULT 'manual',
  `payment_terms` varchar(20) NOT NULL DEFAULT 'advance_balance',
  `advance_percent` decimal(5, 2) NULL,
  `spec_notes` text NULL,
  `packed_on` date NULL,
  `packing_notes` text NULL,
  `transport_route` varchar(30) NULL,
  `transport_from` varchar(100) NULL,
  `transport_to` varchar(100) NULL,
  `transporter_name` varchar(191) NULL,
  `transport_mode` varchar(60) NULL,
  `transport_contact` varchar(100) NULL,
  `tracking_no` varchar(100) NULL,
  `tracking_url` varchar(500) NULL,
  `transport_weight_kg` decimal(12, 2) NULL,
  `dispatched_on` date NULL,
  `transport_amount_inr` decimal(15, 2) NOT NULL DEFAULT '0',
  `transport_paid_on` date NULL,
  `transport_payment_ref` varchar(150) NULL,
  `transport_notes` text NULL,
  `port_name` varchar(60) NULL,
  `port_agent` varchar(191) NULL,
  `port_arrived_on` date NULL,
  `port_collected_on` date NULL,
  `port_charge_inr` decimal(15, 2) NOT NULL DEFAULT '0',
  `port_notes` text NULL,
  `cargo_agent` varchar(191) NULL,
  `cargo_mode` varchar(10) NULL,
  `cargo_ref` varchar(100) NULL,
  `cargo_shipped_on` date NULL,
  `cargo_arrived_on` date NULL,
  `cargo_cleared_on` date NULL,
  `cargo_weight_kg` decimal(12, 2) NULL,
  `cargo_rate_per_kg` decimal(15, 2) NOT NULL DEFAULT '0',
  `cargo_clearance_charge` decimal(15, 2) NOT NULL DEFAULT '0',
  `cargo_other_charges` decimal(15, 2) NOT NULL DEFAULT '0',
  `cargo_notes` text NULL,
  `forklift_charge` decimal(15, 2) NOT NULL DEFAULT '0',
  `forklift_details` varchar(191) NULL,
  `forklift_paid_on` date NULL,
  `local_transport_charge` decimal(15, 2) NOT NULL DEFAULT '0',
  `local_transport_details` varchar(191) NULL,
  `local_transport_paid_on` date NULL,
  `delivered_on` date NULL,
  `delivered_to` varchar(191) NULL,
  `delivery_notes` text NULL,
  `allocation_basis` varchar(10) NOT NULL DEFAULT 'weight',
  `notes` text NULL,
  `created_by` bigint unsigned NULL,
  `updated_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  `deleted_at` timestamp NULL,
  UNIQUE KEY `import_orders_po_no_unique` (`po_no`),
  KEY `import_orders_stage_index` (`stage`),
  CONSTRAINT `import_orders_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `import_suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Machines on each PO: price, specification, wooden packing
CREATE TABLE IF NOT EXISTS `import_order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` bigint unsigned NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(191) NOT NULL,
  `model` varchar(191) NULL,
  `description` text NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `unit_price_inr` decimal(15, 2) NOT NULL DEFAULT '0',
  `specifications` json NULL,
  `spec_notes` text NULL,
  `packing_charge_inr` decimal(15, 2) NOT NULL DEFAULT '0',
  `net_weight_kg` decimal(12, 2) NULL,
  `gross_weight_kg` decimal(12, 2) NULL,
  `length_cm` decimal(10, 2) NULL,
  `width_cm` decimal(10, 2) NULL,
  `height_cm` decimal(10, 2) NULL,
  `cbm` decimal(12, 4) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  CONSTRAINT `import_order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `import_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Supplier payments (full / advance / balance, TT or local transfer)
CREATE TABLE IF NOT EXISTS `import_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` bigint unsigned NOT NULL,
  `kind` varchar(20) NOT NULL,
  `paid_on` date NOT NULL,
  `amount_inr` decimal(15, 2) NOT NULL,
  `rate` decimal(12, 6) NOT NULL,
  `amount_lkr` decimal(15, 2) NOT NULL,
  `method` varchar(20) NOT NULL,
  `bank_name` varchar(191) NULL,
  `from_account` varchar(100) NULL,
  `reference_no` varchar(150) NULL,
  `bank_charges_lkr` decimal(15, 2) NOT NULL DEFAULT '0',
  `description` text NULL,
  `created_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  CONSTRAINT `import_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `import_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Documents: proforma, payment proofs, packing images, receipts, cargo bill
CREATE TABLE IF NOT EXISTS `import_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NULL,
  `payment_id` bigint unsigned NULL,
  `category` varchar(30) NOT NULL,
  `file_path` varchar(191) NOT NULL,
  `file_name` varchar(191) NOT NULL,
  `mime` varchar(120) NULL,
  `size` bigint unsigned NOT NULL DEFAULT '0',
  `uploaded_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  KEY `import_documents_category_index` (`category`),
  CONSTRAINT `import_documents_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `import_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_documents_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `import_order_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_documents_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `import_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Manual shipment tracking updates
CREATE TABLE IF NOT EXISTS `import_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` bigint unsigned NOT NULL,
  `status` varchar(60) NOT NULL,
  `event_at` datetime NOT NULL,
  `location` varchar(150) NULL,
  `description` text NULL,
  `created_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  KEY `import_events_order_id_event_at_index` (`order_id`, `event_at`),
  CONSTRAINT `import_events_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `import_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Permissions
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT p.name, 'web', NOW(), NOW() FROM (
  SELECT 'imports.view' name UNION ALL SELECT 'imports.manage' UNION ALL SELECT 'imports.delete'
) p
WHERE NOT EXISTS (SELECT 1 FROM `permissions` x WHERE x.name = p.name AND x.guard_name = 'web');

-- Grants: super_admin + branch_manager get all three,
-- accountant + purchase_officer get view + manage
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id
FROM `permissions` p
JOIN `roles` r ON r.guard_name = 'web'
WHERE p.guard_name = 'web'
  AND (
       (r.name IN ('super_admin', 'branch_manager') AND p.name IN ('imports.view','imports.manage','imports.delete'))
    OR (r.name IN ('accountant', 'purchase_officer') AND p.name IN ('imports.view','imports.manage'))
  );

-- 8. Mark the migrations as run, so a later `php artisan migrate` skips them
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`)
FROM (
  SELECT '2026_12_22_120000_create_machine_import_tables' migration
  UNION ALL SELECT '2026_12_22_120001_add_import_permissions'
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);

-- 9. Clear the cached permission list so the new permissions take effect now
DELETE FROM `cache` WHERE `key` LIKE '%spatie.permission.cache%';

-- 10. Check: should list the 6 tables
SHOW TABLES LIKE 'import\_%';
