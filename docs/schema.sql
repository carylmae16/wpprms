-- ============================================================================
-- WPPRMS — Integrated MySQL 8+ Database Schema (Versions 1 & 2)
-- Engine: InnoDB | Charset: utf8mb4
-- Total Tables: 40 Integrated Tables (Core + Catalog + V1 + V2)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `wpprms`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `wpprms`;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- GROUP A: CORE ORGANIZATION, EMPLOYEES, USERS, 5-ROLE RBAC & AUDIT TRAIL
-- ============================================================================

CREATE TABLE `organizational_units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` BIGINT UNSIGNED NULL,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `unit_type` VARCHAR(50) NOT NULL DEFAULT 'office',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organizational_units_code_unique` (`code`),
  CONSTRAINT `organizational_units_parent_id_fk` FOREIGN KEY (`parent_id`) REFERENCES `organizational_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `employees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `employee_no` VARCHAR(50) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `middle_name` VARCHAR(100) NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `position` VARCHAR(150) NULL,
  `email` VARCHAR(255) NULL,
  `employment_status` VARCHAR(50) NOT NULL DEFAULT 'active',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_employee_no_unique` (`employee_no`),
  UNIQUE KEY `employees_email_unique` (`email`),
  CONSTRAINT `employees_unit_id_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_system_role` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB;

CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `action` VARCHAR(40) NOT NULL,
  `group_tag` VARCHAR(60) NOT NULL DEFAULT 'general',
  `description` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB;

CREATE TABLE `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `role_permissions_role_id_fk` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_permission_id_fk` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` BIGINT UNSIGNED NULL,
  `role_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `email_verified_at` TIMESTAMP NULL,
  `password` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_employee_id_unique` (`employee_id`),
  CONSTRAINT `users_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_role_id_fk` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `user_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  `granted_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_permissions_unique` (`user_id`, `permission_id`),
  CONSTRAINT `user_permissions_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_permissions_permission_id_fk` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_permissions_granted_by_fk` FOREIGN KEY (`granted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `approval_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module_type` VARCHAR(60) NOT NULL,
  `step_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `approver_permission` VARCHAR(100) NOT NULL,
  `min_amount` DECIMAL(15,2) NULL,
  `max_amount` DECIMAL(15,2) NULL,
  `organizational_unit_scope` VARCHAR(40) NOT NULL DEFAULT 'all',
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `approval_rules_module_step_idx` (`module_type`, `step_order`)
) ENGINE=InnoDB;

CREATE TABLE `approval_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `approvable_type` VARCHAR(255) NOT NULL,
  `approvable_id` BIGINT UNSIGNED NOT NULL,
  `step_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `approver_user_id` BIGINT UNSIGNED NOT NULL,
  `decision` VARCHAR(30) NOT NULL,
  `remarks` TEXT NULL,
  `decided_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `approval_logs_morph_idx` (`approvable_type`, `approvable_id`),
  CONSTRAINT `approval_logs_approver_fk` FOREIGN KEY (`approver_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `documentable_type` VARCHAR(255) NOT NULL,
  `documentable_id` BIGINT UNSIGNED NOT NULL,
  `document_category` VARCHAR(60) NOT NULL DEFAULT 'supporting_document',
  `original_name` VARCHAR(255) NOT NULL,
  `stored_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` BIGINT UNSIGNED NOT NULL,
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `documents_morph_idx` (`documentable_type`, `documentable_id`),
  CONSTRAINT `documents_uploader_fk` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `auditable_type` VARCHAR(255) NULL,
  `auditable_id` BIGINT UNSIGNED NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_morph_idx` (`auditable_type`, `auditable_id`),
  KEY `audit_logs_created_at_idx` (`created_at`),
  CONSTRAINT `audit_logs_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `system_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(100) NOT NULL,
  `value` TEXT NULL,
  `value_type` VARCHAR(30) NOT NULL DEFAULT 'string',
  `group` VARCHAR(60) NOT NULL DEFAULT 'general',
  `description` TEXT NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`),
  CONSTRAINT `system_settings_updated_by_fk` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- GROUP B: SHARED ITEM CATALOG (BRIDGE BETWEEN VERSION 1 & VERSION 2)
-- ============================================================================

CREATE TABLE `item_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `default_item_type` VARCHAR(30) NOT NULL DEFAULT 'consumable',
  `coa_account_code` VARCHAR(50) NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_categories_code_unique` (`code`)
) ENGINE=InnoDB;

CREATE TABLE `catalog_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `item_code` VARCHAR(60) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `specifications` TEXT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `item_type` VARCHAR(30) NOT NULL DEFAULT 'consumable',
  `default_unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reorder_level` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_items_item_code_unique` (`item_code`),
  KEY `catalog_items_type_active_idx` (`item_type`, `is_active`),
  CONSTRAINT `catalog_items_category_id_fk` FOREIGN KEY (`category_id`) REFERENCES `item_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- GROUP C: VERSION 1 — PROCUREMENT MANAGEMENT
-- ============================================================================

CREATE TABLE `ppmps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ppmp_no` VARCHAR(60) NOT NULL,
  `fiscal_year` SMALLINT UNSIGNED NOT NULL,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `prepared_by_user_id` BIGINT UNSIGNED NOT NULL,
  `revision_no` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` VARCHAR(40) NOT NULL DEFAULT 'draft',
  `total_estimated_budget` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `submitted_at` TIMESTAMP NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ppmps_ppmp_no_unique` (`ppmp_no`),
  KEY `ppmps_fy_status_idx` (`fiscal_year`, `status`),
  CONSTRAINT `ppmps_unit_id_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppmps_prepared_by_fk` FOREIGN KEY (`prepared_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppmps_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `ppmp_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ppmp_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `estimated_unit_cost` DECIMAL(15,2) NOT NULL,
  `estimated_total_cost` DECIMAL(15,2) NOT NULL,
  `procurement_mode` VARCHAR(100) NULL,
  `q1_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `q2_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `q3_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `q4_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_included_in_app` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `ppmp_items_ppmp_id_fk` FOREIGN KEY (`ppmp_id`) REFERENCES `ppmps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ppmp_items_catalog_item_id_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `ppmp_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ppmp_id` BIGINT UNSIGNED NOT NULL,
  `revision_no` INT UNSIGNED NOT NULL DEFAULT 1,
  `reviewer_user_id` BIGINT UNSIGNED NOT NULL,
  `stage` VARCHAR(40) NOT NULL,
  `decision` VARCHAR(40) NOT NULL,
  `remarks` TEXT NULL,
  `reviewed_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `ppmp_reviews_ppmp_id_fk` FOREIGN KEY (`ppmp_id`) REFERENCES `ppmps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ppmp_reviews_reviewer_fk` FOREIGN KEY (`reviewer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `apps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_no` VARCHAR(60) NOT NULL,
  `fiscal_year` SMALLINT UNSIGNED NOT NULL,
  `app_type` VARCHAR(30) NOT NULL DEFAULT 'final',
  `status` VARCHAR(40) NOT NULL DEFAULT 'draft',
  `total_estimated_budget` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `consolidated_by_user_id` BIGINT UNSIGNED NOT NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `apps_app_no_unique` (`app_no`),
  KEY `apps_fy_type_idx` (`fiscal_year`, `app_type`),
  CONSTRAINT `apps_consolidated_by_fk` FOREIGN KEY (`consolidated_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `apps_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `app_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `total_quantity` INT UNSIGNED NOT NULL,
  `estimated_unit_cost` DECIMAL(15,2) NOT NULL,
  `total_estimated_budget` DECIMAL(15,2) NOT NULL,
  `procurement_mode` VARCHAR(100) NULL,
  `schedule_notes` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `app_items_app_id_fk` FOREIGN KEY (`app_id`) REFERENCES `apps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `app_items_catalog_item_id_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `app_ppmp_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_id` BIGINT UNSIGNED NOT NULL,
  `app_item_id` BIGINT UNSIGNED NOT NULL,
  `ppmp_item_id` BIGINT UNSIGNED NOT NULL,
  `consolidated_quantity` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `app_ppmp_links_unique_item` (`app_id`, `ppmp_item_id`),
  CONSTRAINT `app_ppmp_links_app_id_fk` FOREIGN KEY (`app_id`) REFERENCES `apps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `app_ppmp_links_app_item_id_fk` FOREIGN KEY (`app_item_id`) REFERENCES `app_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `app_ppmp_links_ppmp_item_id_fk` FOREIGN KEY (`ppmp_item_id`) REFERENCES `ppmp_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `procurement_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pr_no` VARCHAR(60) NOT NULL,
  `fiscal_year` SMALLINT UNSIGNED NOT NULL,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL,
  `ppmp_id` BIGINT UNSIGNED NOT NULL,
  `app_id` BIGINT UNSIGNED NOT NULL,
  `purpose` TEXT NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'draft',
  `total_estimated_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `submitted_at` TIMESTAMP NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `procurement_requests_pr_no_unique` (`pr_no`),
  KEY `procurement_requests_fy_status_idx` (`fiscal_year`, `status`),
  CONSTRAINT `pr_unit_id_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_requested_by_fk` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_ppmp_id_fk` FOREIGN KEY (`ppmp_id`) REFERENCES `ppmps` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_app_id_fk` FOREIGN KEY (`app_id`) REFERENCES `apps` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `procurement_request_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `procurement_request_id` BIGINT UNSIGNED NOT NULL,
  `ppmp_item_id` BIGINT UNSIGNED NOT NULL,
  `app_item_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `quantity_requested` INT UNSIGNED NOT NULL,
  `estimated_unit_cost` DECIMAL(15,2) NOT NULL,
  `estimated_total_cost` DECIMAL(15,2) NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `pr_items_pr_id_fk` FOREIGN KEY (`procurement_request_id`) REFERENCES `procurement_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pr_items_ppmp_item_id_fk` FOREIGN KEY (`ppmp_item_id`) REFERENCES `ppmp_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_items_app_item_id_fk` FOREIGN KEY (`app_item_id`) REFERENCES `app_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pr_items_catalog_item_id_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `procurement_status_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `procurement_request_id` BIGINT UNSIGNED NOT NULL,
  `status_from` VARCHAR(40) NULL,
  `status_to` VARCHAR(40) NOT NULL,
  `stage` VARCHAR(60) NOT NULL,
  `remarks` TEXT NULL,
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL,
  `recorded_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `pr_logs_pr_id_fk` FOREIGN KEY (`procurement_request_id`) REFERENCES `procurement_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pr_logs_recorded_by_fk` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `purchase_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_no` VARCHAR(60) NOT NULL,
  `procurement_request_id` BIGINT UNSIGNED NOT NULL,
  `supplier_name` VARCHAR(255) NOT NULL,
  `supplier_address` TEXT NULL,
  `supplier_tin` VARCHAR(50) NULL,
  `po_date` DATE NOT NULL,
  `delivery_terms` VARCHAR(150) NULL,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(40) NOT NULL DEFAULT 'issued',
  `created_by_user_id` BIGINT UNSIGNED NOT NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_orders_po_no_unique` (`po_no`),
  KEY `purchase_orders_status_idx` (`status`),
  CONSTRAINT `po_pr_id_fk` FOREIGN KEY (`procurement_request_id`) REFERENCES `procurement_requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `po_created_by_fk` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `po_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `purchase_order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_order_id` BIGINT UNSIGNED NOT NULL,
  `procurement_request_item_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `quantity_ordered` INT UNSIGNED NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL,
  `total_cost` DECIMAL(15,2) NOT NULL,
  `quantity_delivered` INT UNSIGNED NOT NULL DEFAULT 0,
  `quantity_accepted` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `po_items_po_id_fk` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `po_items_pr_item_id_fk` FOREIGN KEY (`procurement_request_item_id`) REFERENCES `procurement_request_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `po_items_catalog_item_id_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- GROUP D: VERSION 2 — DELIVERIES, IAR, INVENTORY & PROPERTY REGISTRY
-- ============================================================================

CREATE TABLE `deliveries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delivery_no` VARCHAR(60) NOT NULL,
  `purchase_order_id` BIGINT UNSIGNED NOT NULL,
  `delivery_receipt_no` VARCHAR(100) NOT NULL,
  `invoice_no` VARCHAR(100) NULL,
  `delivery_date` DATE NOT NULL,
  `received_by_user_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'received_pending_inspection',
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deliveries_delivery_no_unique` (`delivery_no`),
  CONSTRAINT `deliveries_po_id_fk` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `deliveries_received_by_fk` FOREIGN KEY (`received_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `delivery_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delivery_id` BIGINT UNSIGNED NOT NULL,
  `purchase_order_item_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `quantity_delivered` INT UNSIGNED NOT NULL,
  `quantity_accepted` INT UNSIGNED NOT NULL DEFAULT 0,
  `quantity_rejected` INT UNSIGNED NOT NULL DEFAULT 0,
  `rejection_reason` TEXT NULL,
  `item_classification` VARCHAR(30) NOT NULL DEFAULT 'consumable',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `delivery_items_delivery_id_fk` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `delivery_items_po_item_id_fk` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `delivery_items_catalog_item_id_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `inspection_acceptance_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `iar_no` VARCHAR(60) NOT NULL,
  `delivery_id` BIGINT UNSIGNED NOT NULL,
  `purchase_order_id` BIGINT UNSIGNED NOT NULL,
  `inspection_date` DATE NULL,
  `inspected_by_user_id` BIGINT UNSIGNED NULL,
  `inspection_result` VARCHAR(30) NULL,
  `inspection_remarks` TEXT NULL,
  `acceptance_date` DATE NULL,
  `accepted_by_user_id` BIGINT UNSIGNED NULL,
  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
  `reviewed_at` TIMESTAMP NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `iar_iar_no_unique` (`iar_no`),
  UNIQUE KEY `iar_delivery_id_unique` (`delivery_id`),
  CONSTRAINT `iar_delivery_id_fk` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `iar_po_id_fk` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `iar_inspected_by_fk` FOREIGN KEY (`inspected_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `iar_accepted_by_fk` FOREIGN KEY (`accepted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `iar_reviewed_by_fk` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `inventory_stocks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `catalog_item_id` BIGINT UNSIGNED NOT NULL,
  `quantity_on_hand` INT UNSIGNED NOT NULL DEFAULT 0,
  `quantity_reserved` INT UNSIGNED NOT NULL DEFAULT 0,
  `reorder_level` INT UNSIGNED NOT NULL DEFAULT 0,
  `storage_location` VARCHAR(150) NULL,
  `last_updated_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_stocks_catalog_unique` (`catalog_item_id`),
  CONSTRAINT `inventory_stocks_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `catalog_item_id` BIGINT UNSIGNED NOT NULL,
  `movement_type` VARCHAR(40) NOT NULL,
  `quantity_change` INT NOT NULL,
  `balance_after` INT UNSIGNED NOT NULL,
  `reference_type` VARCHAR(255) NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `performed_by_user_id` BIGINT UNSIGNED NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `stock_movements_item_date_idx` (`catalog_item_id`, `created_at`),
  KEY `stock_movements_ref_idx` (`reference_type`, `reference_id`),
  CONSTRAINT `stock_movements_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_user_fk` FOREIGN KEY (`performed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `properties` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_no` VARCHAR(80) NOT NULL,
  `serial_no` VARCHAR(120) NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `delivery_item_id` BIGINT UNSIGNED NULL,
  `iar_id` BIGINT UNSIGNED NULL,
  `purchase_order_item_id` BIGINT UNSIGNED NULL,
  `item_classification` VARCHAR(30) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `brand_model` VARCHAR(150) NULL,
  `acquisition_cost` DECIMAL(15,2) NOT NULL,
  `acquisition_date` DATE NOT NULL,
  `estimated_useful_life_months` INT UNSIGNED NULL,
  `condition` VARCHAR(30) NOT NULL DEFAULT 'serviceable',
  `status` VARCHAR(30) NOT NULL DEFAULT 'in_stock',
  `current_unit_id` BIGINT UNSIGNED NULL,
  `current_employee_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `properties_property_no_unique` (`property_no`),
  KEY `properties_serial_no_idx` (`serial_no`),
  KEY `properties_status_class_idx` (`status`, `item_classification`),
  CONSTRAINT `properties_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_delivery_item_fk` FOREIGN KEY (`delivery_item_id`) REFERENCES `delivery_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_iar_fk` FOREIGN KEY (`iar_id`) REFERENCES `inspection_acceptance_reports` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_po_item_fk` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_unit_fk` FOREIGN KEY (`current_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_employee_fk` FOREIGN KEY (`current_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- GROUP E & F: VERSION 2 — ISSUANCE, DUAL ACCOUNTABILITY & DISPOSAL
-- ============================================================================

CREATE TABLE `issuance_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_no` VARCHAR(60) NOT NULL,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL,
  `target_employee_id` BIGINT UNSIGNED NULL,
  `purpose` TEXT NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'draft',
  `checked_by_user_id` BIGINT UNSIGNED NULL,
  `checked_at` TIMESTAMP NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `rejection_reason` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issuance_requests_request_no_unique` (`request_no`),
  KEY `issuance_requests_status_idx` (`status`),
  CONSTRAINT `ir_unit_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ir_requested_by_fk` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ir_target_emp_fk` FOREIGN KEY (`target_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ir_checked_by_fk` FOREIGN KEY (`checked_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ir_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `issuance_request_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issuance_request_id` BIGINT UNSIGNED NOT NULL,
  `catalog_item_id` BIGINT UNSIGNED NOT NULL,
  `quantity_requested` INT UNSIGNED NOT NULL,
  `quantity_approved` INT UNSIGNED NOT NULL DEFAULT 0,
  `quantity_issued` INT UNSIGNED NOT NULL DEFAULT 0,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `iri_request_fk` FOREIGN KEY (`issuance_request_id`) REFERENCES `issuance_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `iri_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `issuances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issuance_no` VARCHAR(60) NOT NULL,
  `issuance_request_id` BIGINT UNSIGNED NULL,
  `document_type` VARCHAR(20) NOT NULL,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `accountable_employee_id` BIGINT UNSIGNED NOT NULL,
  `issued_by_user_id` BIGINT UNSIGNED NOT NULL,
  `approved_by_user_id` BIGINT UNSIGNED NULL,
  `issued_at` TIMESTAMP NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'issued_pending_ack',
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issuances_issuance_no_unique` (`issuance_no`),
  KEY `issuances_doc_status_idx` (`document_type`, `status`),
  CONSTRAINT `issuances_request_fk` FOREIGN KEY (`issuance_request_id`) REFERENCES `issuance_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `issuances_unit_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `issuances_employee_fk` FOREIGN KEY (`accountable_employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `issuances_issued_by_fk` FOREIGN KEY (`issued_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `issuances_approved_by_fk` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `issuance_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issuance_id` BIGINT UNSIGNED NOT NULL,
  `issuance_request_item_id` BIGINT UNSIGNED NULL,
  `catalog_item_id` BIGINT UNSIGNED NOT NULL,
  `property_id` BIGINT UNSIGNED NULL,
  `quantity_issued` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `ii_issuance_fk` FOREIGN KEY (`issuance_id`) REFERENCES `issuances` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ii_request_item_fk` FOREIGN KEY (`issuance_request_item_id`) REFERENCES `issuance_request_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ii_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ii_property_fk` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `property_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` BIGINT UNSIGNED NOT NULL,
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `accountable_employee_id` BIGINT UNSIGNED NOT NULL,
  `issuance_item_id` BIGINT UNSIGNED NULL,
  `document_type` VARCHAR(20) NOT NULL,
  `document_no` VARCHAR(60) NOT NULL,
  `assigned_at` TIMESTAMP NOT NULL,
  `acknowledged_at` TIMESTAMP NULL,
  `acknowledged_by_user_id` BIGINT UNSIGNED NULL,
  `ended_at` TIMESTAMP NULL,
  `end_reason` VARCHAR(60) NULL,
  `assigned_by_user_id` BIGINT UNSIGNED NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `pa_property_ended_idx` (`property_id`, `ended_at`),
  KEY `pa_employee_ended_idx` (`accountable_employee_id`, `ended_at`),
  CONSTRAINT `pa_property_fk` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pa_unit_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pa_employee_fk` FOREIGN KEY (`accountable_employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pa_issuance_item_fk` FOREIGN KEY (`issuance_item_id`) REFERENCES `issuance_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pa_ack_by_fk` FOREIGN KEY (`acknowledged_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pa_assigned_by_fk` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `receipt_acknowledgments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issuance_id` BIGINT UNSIGNED NOT NULL,
  `acknowledged_by_user_id` BIGINT UNSIGNED NOT NULL,
  `employee_id` BIGINT UNSIGNED NOT NULL,
  `acknowledged_at` TIMESTAMP NOT NULL,
  `confirmation_method` VARCHAR(40) NOT NULL DEFAULT 'portal_click',
  `ip_address` VARCHAR(45) NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_ack_issuance_unique` (`issuance_id`),
  CONSTRAINT `ra_issuance_fk` FOREIGN KEY (`issuance_id`) REFERENCES `issuances` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ra_user_fk` FOREIGN KEY (`acknowledged_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ra_employee_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `property_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_no` VARCHAR(60) NOT NULL,
  `property_id` BIGINT UNSIGNED NOT NULL,
  `from_unit_id` BIGINT UNSIGNED NOT NULL,
  `from_employee_id` BIGINT UNSIGNED NOT NULL,
  `returned_by_user_id` BIGINT UNSIGNED NOT NULL,
  `received_by_user_id` BIGINT UNSIGNED NOT NULL,
  `return_reason` VARCHAR(60) NOT NULL,
  `condition_on_return` VARCHAR(40) NOT NULL,
  `returned_at` TIMESTAMP NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `property_returns_return_no_unique` (`return_no`),
  CONSTRAINT `pret_property_fk` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pret_unit_fk` FOREIGN KEY (`from_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pret_employee_fk` FOREIGN KEY (`from_employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pret_returned_by_fk` FOREIGN KEY (`returned_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pret_received_by_fk` FOREIGN KEY (`received_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `disposal_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `disposal_no` VARCHAR(60) NOT NULL,
  `form_type` VARCHAR(20) NOT NULL DEFAULT 'IIRUP',
  `organizational_unit_id` BIGINT UNSIGNED NOT NULL,
  `reported_by_user_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'reported',
  `inspected_by_user_id` BIGINT UNSIGNED NULL,
  `inspected_at` TIMESTAMP NULL,
  `inspection_findings` TEXT NULL,
  `recommended_method` VARCHAR(60) NULL,
  `authorized_by_user_id` BIGINT UNSIGNED NULL,
  `authorized_at` TIMESTAMP NULL,
  `authorization_remarks` TEXT NULL,
  `disposal_method` VARCHAR(60) NULL,
  `disposal_date` DATE NULL,
  `disposal_details` TEXT NULL,
  `proceeds_amount` DECIMAL(15,2) NULL,
  `executed_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `disposal_requests_disposal_no_unique` (`disposal_no`),
  KEY `disposal_requests_status_idx` (`status`),
  CONSTRAINT `dr_unit_fk` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `dr_reported_by_fk` FOREIGN KEY (`reported_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `dr_inspected_by_fk` FOREIGN KEY (`inspected_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dr_authorized_by_fk` FOREIGN KEY (`authorized_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dr_executed_by_fk` FOREIGN KEY (`executed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `disposal_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `disposal_request_id` BIGINT UNSIGNED NOT NULL,
  `property_id` BIGINT UNSIGNED NULL,
  `catalog_item_id` BIGINT UNSIGNED NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `acquisition_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `appraised_value` DECIMAL(15,2) NULL,
  `condition_summary` VARCHAR(150) NULL,
  `inspection_notes` TEXT NULL,
  `item_status` VARCHAR(30) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `di_request_fk` FOREIGN KEY (`disposal_request_id`) REFERENCES `disposal_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `di_property_fk` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `di_catalog_fk` FOREIGN KEY (`catalog_item_id`) REFERENCES `catalog_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
