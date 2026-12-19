-- ============================================================================
-- AGRI STORE - HE THONG QUAN LY CUA HANG VAT TU NONG NGHIEP
-- Database: agri_store | MySQL 8.0+ | Engine: InnoDB | Charset: utf8mb4
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `agri_store`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `agri_store`;

-- ----------------------------------------------------------------------------
-- Xoa bang cu neu ton tai (theo thu tu an toan khi FOREIGN_KEY_CHECKS = 0)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `cash_transactions`;
DROP TABLE IF EXISTS `expenses`;
DROP TABLE IF EXISTS `expense_categories`;
DROP TABLE IF EXISTS `supplier_debts`;
DROP TABLE IF EXISTS `customer_debts`;
DROP TABLE IF EXISTS `payment_allocations`;
DROP TABLE IF EXISTS `purchase_payments`;
DROP TABLE IF EXISTS `sale_payments`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `cash_accounts`;
DROP TABLE IF EXISTS `purchase_return_details`;
DROP TABLE IF EXISTS `purchase_returns`;
DROP TABLE IF EXISTS `sales_return_details`;
DROP TABLE IF EXISTS `sales_returns`;
DROP TABLE IF EXISTS `stocktake_details`;
DROP TABLE IF EXISTS `stocktakes`;
DROP TABLE IF EXISTS `stock_transfer_details`;
DROP TABLE IF EXISTS `stock_transfers`;
DROP TABLE IF EXISTS `sale_details`;
DROP TABLE IF EXISTS `sales`;
DROP TABLE IF EXISTS `purchase_details`;
DROP TABLE IF EXISTS `purchase_receipts`;
DROP TABLE IF EXISTS `stock_transactions`;
DROP TABLE IF EXISTS `warehouse_stocks`;
DROP TABLE IF EXISTS `product_batches`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `product_prices`;
DROP TABLE IF EXISTS `product_units`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `units`;
DROP TABLE IF EXISTS `product_categories`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `warehouses`;
DROP TABLE IF EXISTS `stores`;

-- ============================================================================
-- NHOM 1: CUA HANG, KHO, NGUOI DUNG & PHAN QUYEN
-- ============================================================================

CREATE TABLE `stores` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `address` VARCHAR(255) NULL,
  `tax_code` VARCHAR(50) NULL,
  `logo_path` VARCHAR(255) NULL,
  `invoice_footer` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stores_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `warehouses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `address` VARCHAR(255) NULL,
  `manager_name` VARCHAR(120) NULL,
  `phone` VARCHAR(20) NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_warehouses_code` (`code`),
  KEY `idx_warehouses_store` (`store_id`),
  CONSTRAINT `fk_warehouses_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `employee_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NULL,
  `phone` VARCHAR(20) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) NULL,
  `status` ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
  `failed_login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_employee_code` (`employee_code`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_store` (`store_id`),
  KEY `idx_users_phone` (`phone`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_roles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  KEY `idx_user_roles_role` (`role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(50) NOT NULL,
  `code` VARCHAR(80) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permissions_code` (`code`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_role_permissions_perm` (`permission_id`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 2: SAN PHAM, DANH MUC, DON VI TINH & GIA
-- ============================================================================

CREATE TABLE `product_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` BIGINT UNSIGNED NULL,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_code` (`code`),
  KEY `idx_categories_parent` (`parent_id`),
  KEY `idx_categories_name` (`name`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `product_categories` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_units_code` (`code`),
  UNIQUE KEY `uk_units_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `base_unit_id` BIGINT UNSIGNED NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `barcode` VARCHAR(64) NULL,
  `name` VARCHAR(200) NOT NULL,
  `brand` VARCHAR(120) NULL,
  `manufacturer` VARCHAR(150) NULL,
  `active_ingredient` VARCHAR(255) NULL,
  `registration_number` VARCHAR(100) NULL,
  `cost_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `retail_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `min_stock_level` DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
  `track_batch` TINYINT(1) NOT NULL DEFAULT 1,
  `description` TEXT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_products_sku` (`sku`),
  UNIQUE KEY `uk_products_barcode` (`barcode`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_unit` (`base_unit_id`),
  KEY `idx_products_name` (`name`),
  KEY `idx_products_brand` (`brand`),
  KEY `idx_products_ingredient` (`active_ingredient`),
  KEY `idx_products_status` (`status`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_products_base_unit` FOREIGN KEY (`base_unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_products_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `barcode` VARCHAR(64) NULL,
  `sale_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_base_unit` TINYINT(1) NOT NULL DEFAULT 0,
  `is_default_purchase` TINYINT(1) NOT NULL DEFAULT 0,
  `is_default_sale` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product_units_pair` (`product_id`, `unit_id`),
  UNIQUE KEY `uk_product_units_barcode` (`barcode`),
  KEY `idx_product_units_unit` (`unit_id`),
  CONSTRAINT `fk_product_units_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_product_units_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_product_units_rate` CHECK (`conversion_rate` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_prices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `product_unit_id` BIGINT UNSIGNED NULL,
  `price_type` ENUM('cost','retail') NOT NULL,
  `old_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `new_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reason` VARCHAR(255) NULL,
  `changed_by` BIGINT UNSIGNED NULL,
  `effective_from` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_prices_product` (`product_id`),
  KEY `idx_product_prices_type` (`price_type`),
  KEY `idx_product_prices_date` (`effective_from`),
  CONSTRAINT `fk_product_prices_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_product_prices_unit` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_product_prices_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_product` (`product_id`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 3: DOI TAC (NHA CUNG CAP & KHACH HANG)
-- ============================================================================

CREATE TABLE `suppliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `address` VARCHAR(255) NULL,
  `tax_code` VARCHAR(50) NULL,
  `contact_person` VARCHAR(120) NULL,
  `bank_name` VARCHAR(120) NULL,
  `bank_account` VARCHAR(60) NULL,
  `opening_debt` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `current_debt` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_suppliers_code` (`code`),
  KEY `idx_suppliers_name` (`name`),
  KEY `idx_suppliers_phone` (`phone`),
  KEY `idx_suppliers_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `address` VARCHAR(255) NULL,
  `customer_type` ENUM('retail','farmer','agent','cooperative') NOT NULL DEFAULT 'farmer',
  `tax_code` VARCHAR(50) NULL,
  `growing_area` VARCHAR(180) NULL,
  `crop_type` VARCHAR(180) NULL,
  `season_note` VARCHAR(255) NULL,
  `credit_limit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `opening_debt` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `current_debt` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_walk_in` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_customers_code` (`code`),
  KEY `idx_customers_name` (`name`),
  KEY `idx_customers_phone` (`phone`),
  KEY `idx_customers_type` (`customer_type`),
  KEY `idx_customers_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 4: KHO HANG THEO LO & BIEN DONG KHO (FEFO)
-- ============================================================================

CREATE TABLE `product_batches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NULL,
  `batch_code` VARCHAR(60) NOT NULL,
  `manufacture_date` DATE NULL,
  `expiry_date` DATE NULL,
  `cost_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_batches_product_code` (`product_id`, `batch_code`),
  KEY `idx_batches_expiry` (`expiry_date`),
  KEY `idx_batches_supplier` (`supplier_id`),
  CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_batches_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `warehouse_stocks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_warehouse_stocks_key` (`warehouse_id`, `product_id`, `batch_id`),
  KEY `idx_warehouse_stocks_product` (`product_id`),
  KEY `idx_warehouse_stocks_batch` (`batch_id`),
  KEY `idx_warehouse_stocks_qty` (`quantity`),
  CONSTRAINT `fk_warehouse_stocks_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_warehouse_stocks_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_warehouse_stocks_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_warehouse_stocks_qty` CHECK (`quantity` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_code` VARCHAR(50) NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `transaction_type` ENUM(
    'purchase_in',
    'sale_out',
    'transfer_out',
    'transfer_in',
    'sale_return_in',
    'purchase_return_out',
    'stocktake_adjust',
    'manual_adjust',
    'purchase_cancel_out',
    'sale_cancel_in'
  ) NOT NULL,
  `reference_type` VARCHAR(50) NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `reference_code` VARCHAR(50) NULL,
  `quantity_change` DECIMAL(15,4) NOT NULL,
  `quantity_before` DECIMAL(15,4) NOT NULL,
  `quantity_after` DECIMAL(15,4) NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `note` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stock_tx_code` (`transaction_code`),
  KEY `idx_stock_tx_wh_prod` (`warehouse_id`, `product_id`),
  KEY `idx_stock_tx_batch` (`batch_id`),
  KEY `idx_stock_tx_type` (`transaction_type`),
  KEY `idx_stock_tx_ref` (`reference_type`, `reference_id`),
  KEY `idx_stock_tx_created` (`created_at`),
  CONSTRAINT `fk_stock_tx_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stock_tx_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stock_tx_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stock_tx_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 5: QUY TIEN & CHUNG TU THANH TOAN (TAO TRUOC DE THAM CHIEU)
-- ============================================================================

CREATE TABLE `cash_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `account_type` ENUM('cash','bank') NOT NULL DEFAULT 'cash',
  `bank_name` VARCHAR(120) NULL,
  `account_number` VARCHAR(60) NULL,
  `account_holder` VARCHAR(120) NULL,
  `opening_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `current_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cash_accounts_code` (`code`),
  KEY `idx_cash_accounts_store` (`store_id`),
  CONSTRAINT `fk_cash_accounts_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_code` VARCHAR(40) NOT NULL,
  `payment_type` ENUM('customer_receipt','supplier_payment') NOT NULL,
  `partner_type` ENUM('customer','supplier') NOT NULL,
  `partner_id` BIGINT UNSIGNED NOT NULL,
  `cash_account_id` BIGINT UNSIGNED NOT NULL,
  `payment_method` ENUM('cash','bank_transfer') NOT NULL DEFAULT 'cash',
  `payment_date` DATETIME NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL,
  `allocated_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `unallocated_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_payments_code` (`payment_code`),
  KEY `idx_payments_partner` (`partner_type`, `partner_id`),
  KEY `idx_payments_date` (`payment_date`),
  KEY `idx_payments_type` (`payment_type`),
  CONSTRAINT `fk_payments_cash_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_payments_amount` CHECK (`total_amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_allocations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_id` BIGINT UNSIGNED NOT NULL,
  `reference_type` ENUM('sale','purchase_receipt') NOT NULL,
  `reference_id` BIGINT UNSIGNED NOT NULL,
  `allocated_amount` DECIMAL(15,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_alloc_payment` (`payment_id`),
  KEY `idx_alloc_ref` (`reference_type`, `reference_id`),
  CONSTRAINT `fk_alloc_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_alloc_amount` CHECK (`allocated_amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 6: NHAP HANG
-- ============================================================================

CREATE TABLE `purchase_receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_code` VARCHAR(40) NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `receipt_date` DATETIME NOT NULL,
  `status` ENUM('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `debt_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_purchase_receipts_code` (`receipt_code`),
  KEY `idx_purchases_date` (`receipt_date`),
  KEY `idx_purchases_supplier` (`supplier_id`),
  KEY `idx_purchases_warehouse` (`warehouse_id`),
  KEY `idx_purchases_status` (`status`),
  CONSTRAINT `fk_purchases_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchases_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchases_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchases_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchases_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_purchases_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_receipt_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NULL,
  `batch_code` VARCHAR(60) NOT NULL,
  `manufacture_date` DATE NULL,
  `expiry_date` DATE NULL,
  `quantity` DECIMAL(15,4) NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `base_quantity` DECIMAL(15,4) NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_purchase_details_receipt` (`purchase_receipt_id`),
  KEY `idx_purchase_details_product` (`product_id`),
  KEY `idx_purchase_details_batch` (`batch_id`),
  CONSTRAINT `fk_purchase_details_receipt` FOREIGN KEY (`purchase_receipt_id`) REFERENCES `purchase_receipts` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_purchase_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_details_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_purchase_details_qty` CHECK (`quantity` > 0 AND `conversion_rate` > 0 AND `base_quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_receipt_id` BIGINT UNSIGNED NOT NULL,
  `payment_id` BIGINT UNSIGNED NULL,
  `cash_account_id` BIGINT UNSIGNED NOT NULL,
  `payment_method` ENUM('cash','bank_transfer') NOT NULL DEFAULT 'cash',
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_date` DATETIME NOT NULL,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `note` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_purchase_pay_receipt` (`purchase_receipt_id`),
  KEY `idx_purchase_pay_payment` (`payment_id`),
  CONSTRAINT `fk_purchase_pay_receipt` FOREIGN KEY (`purchase_receipt_id`) REFERENCES `purchase_receipts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_pay_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_pay_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_pay_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_purchase_pay_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 7: BAN HANG POS
-- ============================================================================

CREATE TABLE `sales` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_code` VARCHAR(40) NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `sale_date` DATETIME NOT NULL,
  `status` ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'completed',
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `item_discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_type` ENUM('amount','percent') NOT NULL DEFAULT 'amount',
  `discount_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `debt_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `change_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'paid',
  `payment_method` ENUM('cash','bank_transfer','mixed','credit') NOT NULL DEFAULT 'cash',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sales_invoice_code` (`invoice_code`),
  KEY `idx_sales_date` (`sale_date`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_warehouse` (`warehouse_id`),
  KEY `idx_sales_status` (`status`),
  KEY `idx_sales_payment_status` (`payment_status`),
  CONSTRAINT `fk_sales_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sale_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(15,4) NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `base_quantity` DECIMAL(15,4) NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `cost_price` DECIMAL(15,2) NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(15,2) NOT NULL,
  `line_cost` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sale_details_sale` (`sale_id`),
  KEY `idx_sale_details_product` (`product_id`),
  KEY `idx_sale_details_batch` (`batch_id`),
  CONSTRAINT `fk_sale_details_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_sale_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sale_details_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sale_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_sale_details_qty` CHECK (`quantity` > 0 AND `conversion_rate` > 0 AND `base_quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sale_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `payment_id` BIGINT UNSIGNED NULL,
  `cash_account_id` BIGINT UNSIGNED NOT NULL,
  `payment_method` ENUM('cash','bank_transfer') NOT NULL DEFAULT 'cash',
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_date` DATETIME NOT NULL,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `note` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sale_pay_sale` (`sale_id`),
  KEY `idx_sale_pay_payment` (`payment_id`),
  CONSTRAINT `fk_sale_pay_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sale_pay_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_sale_pay_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sale_pay_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_sale_pay_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 8: CHUYEN KHO & KIEM KE KHO
-- ============================================================================

CREATE TABLE `stock_transfers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transfer_code` VARCHAR(40) NOT NULL,
  `from_warehouse_id` BIGINT UNSIGNED NOT NULL,
  `to_warehouse_id` BIGINT UNSIGNED NOT NULL,
  `transfer_date` DATETIME NOT NULL,
  `status` ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_transfers_code` (`transfer_code`),
  KEY `idx_transfers_from` (`from_warehouse_id`),
  KEY `idx_transfers_to` (`to_warehouse_id`),
  KEY `idx_transfers_date` (`transfer_date`),
  CONSTRAINT `fk_transfers_from_wh` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transfers_to_wh` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transfers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transfers_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_transfers_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_transfers_diff_wh` CHECK (`from_warehouse_id` <> `to_warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transfer_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_transfer_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(15,4) NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `base_quantity` DECIMAL(15,4) NOT NULL,
  `note` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_transfer_details_parent` (`stock_transfer_id`),
  CONSTRAINT `fk_transfer_details_parent` FOREIGN KEY (`stock_transfer_id`) REFERENCES `stock_transfers` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_transfer_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transfer_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transfer_details_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_transfer_details_qty` CHECK (`quantity` > 0 AND `conversion_rate` > 0 AND `base_quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stocktakes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stocktake_code` VARCHAR(40) NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `stocktake_date` DATETIME NOT NULL,
  `status` ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stocktakes_code` (`stocktake_code`),
  KEY `idx_stocktakes_wh` (`warehouse_id`),
  KEY `idx_stocktakes_date` (`stocktake_date`),
  CONSTRAINT `fk_stocktakes_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stocktakes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stocktakes_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_stocktakes_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stocktake_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stocktake_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `system_quantity` DECIMAL(15,4) NOT NULL,
  `actual_quantity` DECIMAL(15,4) NOT NULL,
  `difference_quantity` DECIMAL(15,4) NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `difference_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reason` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_stocktake_details_parent` (`stocktake_id`),
  CONSTRAINT `fk_stocktake_details_parent` FOREIGN KEY (`stocktake_id`) REFERENCES `stocktakes` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_stocktake_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stocktake_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_stocktake_details_qty` CHECK (`system_quantity` >= 0 AND `actual_quantity` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 9: TRA HANG (KHACH HANG & NHA CUNG CAP)
-- ============================================================================

CREATE TABLE `sales_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_code` VARCHAR(40) NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `return_date` DATETIME NOT NULL,
  `status` ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'completed',
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `refund_method` ENUM('cash','bank_transfer','reduce_debt','mixed') NOT NULL DEFAULT 'cash',
  `cash_account_id` BIGINT UNSIGNED NULL,
  `refund_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `debt_reduced_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reason` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sales_returns_code` (`return_code`),
  KEY `idx_sales_returns_sale` (`sale_id`),
  KEY `idx_sales_returns_customer` (`customer_id`),
  KEY `idx_sales_returns_date` (`return_date`),
  CONSTRAINT `fk_sales_returns_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_returns_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_returns_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_returns_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_returns_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_sales_returns_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_returns_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_sales_returns_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sales_return_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sales_return_id` BIGINT UNSIGNED NOT NULL,
  `sale_detail_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(15,4) NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `base_quantity` DECIMAL(15,4) NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `cost_price` DECIMAL(15,2) NOT NULL,
  `line_total` DECIMAL(15,2) NOT NULL,
  `condition_status` ENUM('good','damaged','expired') NOT NULL DEFAULT 'good',
  PRIMARY KEY (`id`),
  KEY `idx_sales_ret_details_parent` (`sales_return_id`),
  CONSTRAINT `fk_sales_ret_details_parent` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_sales_ret_details_sale_detail` FOREIGN KEY (`sale_detail_id`) REFERENCES `sale_details` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_sales_ret_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_ret_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sales_ret_details_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_sales_ret_details_qty` CHECK (`quantity` > 0 AND `conversion_rate` > 0 AND `base_quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_code` VARCHAR(40) NOT NULL,
  `purchase_receipt_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `return_date` DATETIME NOT NULL,
  `status` ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'completed',
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `settlement_method` ENUM('cash','bank_transfer','reduce_debt','mixed') NOT NULL DEFAULT 'reduce_debt',
  `cash_account_id` BIGINT UNSIGNED NULL,
  `refund_received_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `debt_reduced_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reason` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_purchase_returns_code` (`return_code`),
  KEY `idx_purchase_returns_receipt` (`purchase_receipt_id`),
  KEY `idx_purchase_returns_supplier` (`supplier_id`),
  KEY `idx_purchase_returns_date` (`return_date`),
  CONSTRAINT `fk_purchase_returns_receipt` FOREIGN KEY (`purchase_receipt_id`) REFERENCES `purchase_receipts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_returns_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_returns_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_returns_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_returns_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_returns_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_returns_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_returns_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_return_details` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_return_id` BIGINT UNSIGNED NOT NULL,
  `purchase_detail_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(15,4) NOT NULL,
  `conversion_rate` DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
  `base_quantity` DECIMAL(15,4) NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `line_total` DECIMAL(15,2) NOT NULL,
  `reason` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_purchase_ret_details_parent` (`purchase_return_id`),
  CONSTRAINT `fk_purchase_ret_details_parent` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_purchase_ret_details_pdetail` FOREIGN KEY (`purchase_detail_id`) REFERENCES `purchase_details` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_ret_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_ret_details_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_ret_details_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_purchase_ret_details_qty` CHECK (`quantity` > 0 AND `conversion_rate` > 0 AND `base_quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 10: SO CAI CONG NO, CHI PHI & THU CHI
-- ============================================================================

CREATE TABLE `customer_debts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `transaction_date` DATETIME NOT NULL,
  `reference_type` ENUM('opening','sale','payment','sales_return','sale_cancel','adjustment') NOT NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `reference_code` VARCHAR(50) NULL,
  `debit_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `credit_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `balance_before` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `note` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cust_debts_customer` (`customer_id`),
  KEY `idx_cust_debts_date` (`transaction_date`),
  KEY `idx_cust_debts_ref` (`reference_type`, `reference_id`),
  CONSTRAINT `fk_cust_debts_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cust_debts_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supplier_debts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `transaction_date` DATETIME NOT NULL,
  `reference_type` ENUM('opening','purchase_receipt','payment','purchase_return','purchase_cancel','adjustment') NOT NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `reference_code` VARCHAR(50) NULL,
  `debit_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `credit_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `balance_before` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `note` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_supp_debts_supplier` (`supplier_id`),
  KEY `idx_supp_debts_date` (`transaction_date`),
  KEY `idx_supp_debts_ref` (`reference_type`, `reference_id`),
  CONSTRAINT `fk_supp_debts_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_supp_debts_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expense_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_expense_categories_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expenses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `expense_code` VARCHAR(40) NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `expense_category_id` BIGINT UNSIGNED NOT NULL,
  `cash_account_id` BIGINT UNSIGNED NOT NULL,
  `expense_date` DATETIME NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_method` ENUM('cash','bank_transfer') NOT NULL DEFAULT 'cash',
  `recipient` VARCHAR(150) NULL,
  `description` TEXT NULL,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_expenses_code` (`expense_code`),
  KEY `idx_expenses_date` (`expense_date`),
  KEY `idx_expenses_category` (`expense_category_id`),
  CONSTRAINT `fk_expenses_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_expenses_category` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_expenses_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_expenses_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_expenses_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cash_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_code` VARCHAR(40) NOT NULL,
  `cash_account_id` BIGINT UNSIGNED NOT NULL,
  `transaction_type` ENUM('in','out') NOT NULL,
  `category` ENUM('sale','customer_debt','purchase','supplier_debt','expense','sales_return','purchase_return','other_in','other_out') NOT NULL,
  `reference_type` VARCHAR(50) NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `reference_code` VARCHAR(50) NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `balance_before` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `transaction_date` DATETIME NOT NULL,
  `payer_receiver` VARCHAR(150) NULL,
  `description` TEXT NULL,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cash_tx_code` (`transaction_code`),
  KEY `idx_cash_tx_account` (`cash_account_id`),
  KEY `idx_cash_tx_date` (`transaction_date`),
  KEY `idx_cash_tx_type` (`transaction_type`),
  KEY `idx_cash_tx_ref` (`reference_type`, `reference_id`),
  CONSTRAINT `fk_cash_tx_account` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cash_tx_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cash_tx_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_cash_tx_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NHOM 11: HE THONG & NHAT KY HOAT DONG
-- ============================================================================

CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `username` VARCHAR(60) NULL,
  `action` VARCHAR(40) NOT NULL,
  `table_name` VARCHAR(80) NOT NULL,
  `record_id` BIGINT UNSIGNED NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_table_record` (`table_name`, `record_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `description` VARCHAR(255) NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`),
  KEY `idx_settings_group` (`setting_group`),
  CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DU LIEU KHOI TAO & DU LIEU MAU KIEM THU (AGRI STORE)
-- Mat khau mac dinh cua tat ca tai khoan mau: password
-- (Hash chuan PHP password_hash('password', PASSWORD_BCRYPT))
-- ============================================================================

INSERT INTO `stores` (`id`, `code`, `name`, `phone`, `email`, `address`, `tax_code`, `invoice_footer`, `is_active`) VALUES
(1, 'AGRI01', 'Cửa hàng Vật tư Nông nghiệp AGRI STORE', '0909 123 456', 'lienhe@agristore.vn', 'Số 128 Quốc lộ 1A, Huyện Châu Thành, Tỉnh Long An', '1101987654', 'Cảm ơn Quý bà con đã tin tưởng AGRI STORE! Chúc vụ mùa bội thu!', 1);

INSERT INTO `warehouses` (`id`, `store_id`, `code`, `name`, `address`, `manager_name`, `phone`, `is_default`, `is_active`) VALUES
(1, 1, 'KHO-CHINH', 'Kho Chính (Cửa hàng)', 'Số 128 QL1A, Châu Thành, Long An', 'Trần Minh Khôi', '0909 111 222', 1, 1),
(2, 1, 'KHO-BVTV', 'Kho Thuốc BVTV & Hạt giống', 'Lô B, Số 128 QL1A, Châu Thành, Long An', 'Trần Minh Khôi', '0909 111 223', 0, 1);

INSERT INTO `roles` (`id`, `code`, `name`, `description`, `is_system`) VALUES
(1, 'admin', 'Admin', 'Quản trị toàn bộ hệ thống, phân quyền và sao lưu dữ liệu', 1),
(2, 'manager', 'Quản lý cửa hàng', 'Quản lý hoạt động kinh doanh, kho hàng, giá cả và báo cáo', 1),
(3, 'cashier', 'Nhân viên bán hàng', 'Bán hàng POS, lập hóa đơn, quản lý khách hàng và trả hàng khách', 1),
(4, 'warehouse', 'Nhân viên kho', 'Nhập hàng, chuyển kho, kiểm kê và theo dõi lô/hạn sử dụng', 1),
(5, 'accountant', 'Nhân viên kế toán', 'Quản lý công nợ, thu chi quỹ, chi phí và báo cáo tài chính', 1);

INSERT INTO `users` (`id`, `store_id`, `employee_code`, `full_name`, `username`, `email`, `phone`, `password_hash`, `status`) VALUES
(1, 1, 'NV001', 'Nguyễn Quản Trị', 'admin', 'admin@agristore.vn', '0909000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(2, 1, 'NV002', 'Lê Thị Quản Lý', 'quanly', 'quanly@agristore.vn', '0909000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(3, 1, 'NV003', 'Phạm Văn Bán Hàng', 'banhang', 'banhang@agristore.vn', '0909000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(4, 1, 'NV004', 'Trần Minh Khôi', 'thukho', 'thukho@agristore.vn', '0909000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
(5, 1, 'NV005', 'Võ Thị Kế Toán', 'ketoan', 'ketoan@agristore.vn', '0909000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1), (2, 2), (3, 3), (4, 4), (5, 5);

INSERT INTO `permissions` (`id`, `module`, `code`, `name`) VALUES
(1, 'dashboard', 'dashboard.view', 'Xem tổng quan Dashboard'),
(2, 'products', 'products.view', 'Xem danh sách sản phẩm'),
(3, 'products', 'products.manage', 'Thêm, sửa, ngừng kinh doanh sản phẩm'),
(4, 'categories', 'categories.manage', 'Quản lý danh mục & đơn vị tính'),
(5, 'suppliers', 'suppliers.view', 'Xem nhà cung cấp'),
(6, 'suppliers', 'suppliers.manage', 'Thêm, sửa, ngừng hoạt động nhà cung cấp'),
(7, 'customers', 'customers.view', 'Xem khách hàng'),
(8, 'customers', 'customers.manage', 'Thêm, sửa, ngừng hoạt động khách hàng'),
(9, 'purchases', 'purchases.view', 'Xem phiếu nhập hàng'),
(10, 'purchases', 'purchases.manage', 'Tạo, xác nhận, hủy phiếu nhập hàng'),
(11, 'sales', 'sales.pos', 'Bán hàng POS & xuất hóa đơn'),
(12, 'sales', 'sales.view', 'Xem lịch sử bán hàng'),
(13, 'sales', 'sales.cancel', 'Hủy hóa đơn bán hàng'),
(14, 'inventory', 'inventory.view', 'Xem tồn kho, lô hàng & cảnh báo HSD'),
(15, 'inventory', 'inventory.transfer', 'Lập & xác nhận chuyển kho'),
(16, 'inventory', 'inventory.stocktake', 'Lập & cân bằng kiểm kê kho'),
(17, 'returns', 'returns.manage', 'Xử lý trả hàng khách & trả hàng NCC'),
(18, 'debts', 'debts.manage', 'Quản lý công nợ & thanh toán phân bổ'),
(19, 'cash', 'cash.manage', 'Quản lý thu chi & tài khoản quỹ'),
(20, 'expenses', 'expenses.manage', 'Quản lý chi phí cửa hàng'),
(21, 'reports', 'reports.view', 'Xem báo cáo vận hành & xuất Excel/PDF'),
(22, 'reports', 'reports.profit', 'Xem báo cáo doanh thu, lợi nhuận & tài chính'),
(23, 'users', 'users.manage', 'Quản lý nhân viên & tài khoản'),
(24, 'roles', 'roles.manage', 'Phân quyền vai trò'),
(25, 'settings', 'settings.manage', 'Cài đặt hệ thống & sao lưu dữ liệu'),
(26, 'audit', 'audit.view', 'Xem nhật ký hoạt động');

-- Admin co tat ca quyen (1..26)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Quan ly cua hang (1..22, 26)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),
(2,11),(2,12),(2,13),(2,14),(2,15),(2,16),(2,17),(2,18),(2,19),(2,20),
(2,21),(2,22),(2,26);

-- Nhan vien ban hang
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3,1),(3,2),(3,7),(3,8),(3,11),(3,12),(3,14),(3,17);

-- Nhan vien kho
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(4,1),(4,2),(4,5),(4,9),(4,10),(4,14),(4,15),(4,16),(4,17),(4,21);

-- Nhan vien ke toan
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(5,1),(5,5),(5,7),(5,9),(5,12),(5,18),(5,19),(5,20),(5,21),(5,22);

-- Danh muc san pham mau (8 nhom theo yeu cau)
INSERT INTO `product_categories` (`id`, `parent_id`, `code`, `name`, `description`, `sort_order`, `is_active`) VALUES
(1, NULL, 'PB', 'Phân bón', 'Các loại phân bón vô cơ NPK, Ure, DAP, Kali và phân hữu cơ vi sinh', 1, 1),
(2, NULL, 'BVTV', 'Thuốc bảo vệ thực vật', 'Nhóm thuốc bảo vệ thực vật theo quy định lưu hành', 2, 1),
(3, 2, 'TTS', 'Thuốc trừ sâu', 'Thuốc đặc trị sâu cuốn lá, rầy nâu, bọ trĩ, sâu đục thân', 3, 1),
(4, 2, 'TTB', 'Thuốc trừ bệnh', 'Thuốc đặc trị đạo ôn, lem lép hạt, thán thư, xì mủ', 4, 1),
(5, 2, 'TTC', 'Thuốc trừ cỏ', 'Thuốc trừ cỏ tiền nảy mầm và hậu nảy mầm', 5, 1),
(6, NULL, 'HG', 'Hạt giống', 'Hạt giống lúa, bắp, rau màu năng suất cao', 6, 1),
(7, NULL, 'DC', 'Dụng cụ nông nghiệp', 'Bình phun thuốc, kéo cắt cành, béc tưới, cuốc xẻng', 7, 1),
(8, NULL, 'VTK', 'Vật tư khác', 'Bạt phủ nông nghiệp, màng phủ, lưới che nắng, bao bì', 8, 1);

-- Don vi tinh
INSERT INTO `units` (`id`, `code`, `name`, `description`, `is_active`) VALUES
(1, 'KG', 'Kg', 'Kilogram - đơn vị khối lượng cơ bản', 1),
(2, 'BAO', 'Bao', 'Bao đóng gói (25kg / 50kg)', 1),
(3, 'CHAI', 'Chai', 'Chai thuốc BVTV / phân bón lá', 1),
(4, 'GOI', 'Gói', 'Gói nhỏ', 1),
(5, 'HOP', 'Hộp', 'Hộp đóng nhiều chai/gói', 1),
(6, 'THUNG', 'Thùng', 'Thùng quy cách sỉ', 1),
(7, 'LIT', 'Lít', 'Đơn vị thể tích lít', 1),
(8, 'CAI', 'Cái', 'Cái / Chiếc dụng cụ', 1),
(9, 'CUON', 'Cuộn', 'Cuộn bạt / dây / ống tưới', 1);

-- San pham vat tu nong nghiep mau
INSERT INTO `products` (`id`, `category_id`, `base_unit_id`, `sku`, `barcode`, `name`, `brand`, `manufacturer`, `active_ingredient`, `registration_number`, `cost_price`, `retail_price`, `min_stock_level`, `track_batch`, `description`, `status`, `created_by`) VALUES
(1, 1, 1, 'SP0001', '8935001000011', 'Phân bón NPK Đầu Trâu 20-20-15+TE', 'Đầu Trâu', 'Công ty CP Phân bón Bình Điền', 'N 20% - P2O5 20% - K2O 15% + TE', 'PB-0124/BNN', 14500.00, 17000.00, 150.0000, 1, 'Bón lót và bón thúc cho lúa, cây ăn trái và rau màu. Quy cách 1 Bao = 50 Kg.', 'active', 1),
(2, 1, 1, 'SP0002', '8935001000028', 'Phân bón Ure Cà Mau (Đạm Hạt Đục)', 'Đạm Cà Mau', 'Công ty CP Phân bón Dầu khí Cà Mau', 'Nitơ tổng số (Nts) >= 46.3%', 'PB-0089/BNN', 11200.00, 13000.00, 200.0000, 1, 'Phân đạm hạt đục tan chậm giúp cây phát triển thân lá mạnh. Quy cách 1 Bao = 50 Kg.', 'active', 1),
(3, 4, 3, 'SP0003', '8935002000034', 'Thuốc trừ bệnh Amistar Top 325SC 100ml', 'Syngenta', 'Syngenta Việt Nam', 'Azoxystrobin 200g/L + Difenoconazole 125g/L', '1842/CNĐKT-BVTV', 92000.00, 115000.00, 20.0000, 1, 'Đặc trị lem lép hạt lúa, thán thư xoài/thanh long, đốm lá. Pha 15-20ml/bình 25L.', 'active', 1),
(4, 3, 3, 'SP0004', '8935002000041', 'Thuốc trừ sâu Radiant 60SC 100ml', 'Corteva', 'Corteva Agriscience', 'Spinetoram 60g/L', '2156/CNĐKT-BVTV', 135000.00, 165000.00, 15.0000, 1, 'Đặc trị sâu tơ, bọ trĩ, sâu cuốn lá, sâu đục quả thế hệ mới. An toàn thiên địch.', 'active', 1),
(5, 5, 3, 'SP0005', '8935002000058', 'Thuốc trừ cỏ Glufosinate 150SL Chai 1 Lít', 'ADC', 'Công ty TNHH ADC', 'Glufosinate-ammonium 150g/L', '3014/CNĐKT-BVTV', 88000.00, 110000.00, 12.0000, 1, 'Trừ cỏ cháy không chọn lọc vườn cây ăn trái và bờ ruộng.', 'active', 1),
(6, 6, 1, 'SP0006', '8935003000064', 'Hạt giống Lúa OM18 Xác nhận', 'Giống Miền Nam', 'Công ty CP Giống cây trồng Miền Nam', 'Giống lúa thuần OM18 cấp xác nhận', 'HG-0451/TT', 18000.00, 22000.00, 100.0000, 1, 'Thời gian sinh trưởng 95-100 ngày, cứng cây, hạt gạo thon dài. 1 Bao = 25 Kg.', 'active', 1),
(7, 7, 8, 'SP0007', '8935004000070', 'Bình phun thuốc điện 20L Oshima OS-20L', 'Oshima', 'Oshima Việt Nam', NULL, NULL, 780000.00, 950000.00, 3.0000, 0, 'Bình phun ắc quy 12V-8Ah, áp lực mạnh, kèm 4 béc phun inox.', 'active', 1),
(8, 8, 9, 'SP0008', '8935005000086', 'Bạt phủ nông nghiệp 1.2m x 400m (Đen/Bạc)', 'Rạng Đông', 'Nhựa Rạng Đông', 'Màng PE phủ đất chống cỏ dại', NULL, 420000.00, 520000.00, 5.0000, 0, 'Hạn chế cỏ dại, giữ ẩm đất, chống rửa trôi phân bón cho dưa hấu, ớt, cà chua.', 'active', 1);

-- Quy doi da don vi tinh
INSERT INTO `product_units` (`product_id`, `unit_id`, `conversion_rate`, `barcode`, `sale_price`, `is_base_unit`, `is_default_purchase`, `is_default_sale`) VALUES
(1, 1, 1.0000, '8935001000011', 17000.00, 1, 0, 0),
(1, 2, 50.0000, '8935001000012', 830000.00, 0, 1, 1),
(2, 1, 1.0000, '8935001000028', 13000.00, 1, 0, 0),
(2, 2, 50.0000, '8935001000029', 635000.00, 0, 1, 1),
(3, 3, 1.0000, '8935002000034', 115000.00, 1, 0, 1),
(3, 5, 10.0000, '8935002000035', 1120000.00, 0, 0, 0),
(3, 6, 40.0000, '8935002000036', 4400000.00, 0, 1, 0),
(4, 3, 1.0000, '8935002000041', 165000.00, 1, 0, 1),
(4, 6, 40.0000, '8935002000042', 6400000.00, 0, 1, 0),
(5, 3, 1.0000, '8935002000058', 110000.00, 1, 0, 1),
(5, 6, 20.0000, '8935002000059', 2100000.00, 0, 1, 0),
(6, 1, 1.0000, '8935003000064', 22000.00, 1, 0, 0),
(6, 2, 25.0000, '8935003000065', 530000.00, 0, 1, 1),
(7, 8, 1.0000, '8935004000070', 950000.00, 1, 1, 1),
(8, 9, 1.0000, '8935005000086', 520000.00, 1, 1, 1);

INSERT INTO `product_prices` (`product_id`, `product_unit_id`, `price_type`, `old_price`, `new_price`, `reason`, `changed_by`) VALUES
(1, NULL, 'cost', 14000.00, 14500.00, 'Cập nhật giá nhập lô mới T12/2026', 1),
(1, NULL, 'retail', 16500.00, 17000.00, 'Điều chỉnh theo giá phân bón vụ Đông Xuân', 1),
(3, NULL, 'retail', 110000.00, 115000.00, 'Giá niêm yết mới từ hãng Syngenta', 1);

-- Nha cung cap
INSERT INTO `suppliers` (`id`, `code`, `name`, `phone`, `email`, `address`, `tax_code`, `contact_person`, `opening_debt`, `current_debt`, `notes`, `is_active`) VALUES
(1, 'NCC001', 'Công ty CP Phân bón Bình Điền - CN Long An', '02723888999', 'kinhdoanh@binhdien.vn', 'KCN Long Hậu, Cần Giuộc, Long An', '0302551234', 'Anh Hoàng Nam', 0.00, 12000000.00, 'Giao hàng tận kho bằng xe tải 5 tấn', 1),
(2, 'NCC002', 'Công ty TNHH Syngenta Việt Nam - Nhà PP Miền Tây', '02838221100', 'order@syngenta-npp.vn', 'Số 45 Nguyễn Văn Linh, Cần Thơ', '0301998877', 'Chị Thu Hà', 0.00, 0.00, 'Chiết khấu cuối quý 3% nếu đạt doanh số', 1),
(3, 'NCC003', 'Công ty CP Giống cây trồng Miền Nam', '02838444555', 'giong@ssc.com.vn', '282 Lê Văn Sỹ, Tân Bình, TP.HCM', '0302634683', 'Anh Quốc Bảo', 0.00, 0.00, 'Chuyên giống lúa OM18, ST25, Đài Thơm 8', 1);

-- Khach hang (co khach le + nong dan + HTX + dai ly)
INSERT INTO `customers` (`id`, `code`, `name`, `phone`, `address`, `customer_type`, `growing_area`, `crop_type`, `season_note`, `credit_limit`, `opening_debt`, `current_debt`, `is_walk_in`, `is_active`) VALUES
(1, 'KL0001', 'Khách lẻ', NULL, 'Tại quầy cửa hàng', 'retail', NULL, NULL, NULL, 0.00, 0.00, 0.00, 1, 1),
(2, 'KH0001', 'Nguyễn Văn Hùng', '0918234567', 'Ấp 3, Xã Hiệp Thạnh, Châu Thành, Long An', 'farmer', 'Châu Thành - Long An (3.5 ha)', 'Lúa OM18, Thanh long ruột đỏ', 'Vụ Đông Xuân 2026-2027 - hẹn thu hoạch trả nợ', 30000000.00, 0.00, 2380000.00, 0, 1),
(3, 'KH0002', 'HTX Nông nghiệp Tân Lập', '0913777888', 'Xã Tân Lập, Tân Trụ, Long An', 'cooperative', 'Tân Trụ - Long An (45 ha)', 'Lúa ST25, Lúa Đài Thơm 8', 'Thanh toán cuối vụ mỗi 4 tháng', 100000000.00, 5000000.00, 5000000.00, 0, 1),
(4, 'KH0003', 'Vườn Sầu Riêng Chú Tư', '0987654321', 'Ngũ Hiệp, Cai Lậy, Tiền Giang', 'agent', 'Cai Lậy - Tiền Giang (8 ha)', 'Sầu riêng Ri6, Monthong', 'Chủ yếu lấy thuốc trừ bệnh & phân bón lá', 50000000.00, 0.00, 0.00, 0, 1);

-- Tai khoan quy
INSERT INTO `cash_accounts` (`id`, `store_id`, `code`, `name`, `account_type`, `bank_name`, `account_number`, `account_holder`, `opening_balance`, `current_balance`, `is_default`, `is_active`) VALUES
(1, 1, 'CASH-01', 'Tiền mặt tại quầy', 'cash', NULL, NULL, 'AGRI STORE', 50000000.00, 37100000.00, 1, 1),
(2, 1, 'BANK-VCB', 'Vietcombank - AGRI STORE', 'bank', 'Vietcombank CN Long An', '1018889999', 'NGUYEN QUAN TRI', 120000000.00, 120000000.00, 0, 1);

-- Loai chi phi
INSERT INTO `expense_categories` (`id`, `code`, `name`, `description`, `is_active`) VALUES
(1, 'CP-MB', 'Tiền thuê mặt bằng', 'Chi phí thuê cửa hàng và kho bãi hàng tháng', 1),
(2, 'CP-DN', 'Tiền điện, nước, internet', 'Chi phí điện nước sinh hoạt và vận hành kho', 1),
(3, 'CP-VC', 'Chi phí vận chuyển & bốc xếp', 'Thuê xe giao phân bón, bốc vác hàng hóa', 1),
(4, 'CP-LUONG', 'Lương & thưởng nhân viên', 'Chi phí nhân sự hàng tháng', 1),
(5, 'CP-KHAC', 'Chi phí phát sinh khác', 'Văn phòng phẩm, sửa chữa, tiếp khách', 1);

-- Lo hang & HSD (gom lo binh thuong, lo sap het han trong 20 ngay, lo da het han)
INSERT INTO `product_batches` (`id`, `product_id`, `supplier_id`, `batch_code`, `manufacture_date`, `expiry_date`, `cost_price`, `notes`) VALUES
(1, 1, 1, 'BD-NPK-2601', '2026-06-01', '2028-06-01', 14500.00, 'Lô NPK Đầu Trâu nhập T12/2026'),
(2, 2, 1, 'CM-URE-2605', '2026-07-15', '2028-07-15', 11200.00, 'Lô Ure Cà Mau nhập T12/2026'),
(3, 3, 2, 'SYN-AMI-2501', '2025-01-10', '2026-12-22', 92000.00, 'Lô Amistar sắp hết hạn - ưu tiên xuất FEFO'),
(4, 3, 2, 'SYN-AMI-2608', '2026-08-01', '2028-08-01', 92000.00, 'Lô Amistar date mới'),
(5, 4, 2, 'COR-RAD-2604', '2026-04-15', '2028-04-15', 135000.00, 'Lô Radiant 60SC'),
(6, 5, 2, 'ADC-GLU-2411', '2024-11-01', '2026-11-15', 88000.00, 'Lô đã hết hạn cần thu hồi/tiêu hủy'),
(7, 5, 2, 'ADC-GLU-2609', '2026-09-01', '2028-09-01', 88000.00, 'Lô Glufosinate mới'),
(8, 6, 3, 'SSC-OM18-2610', '2026-10-01', '2027-04-01', 18000.00, 'Lô giống lúa vụ Đông Xuân'),
(9, 7, 1, 'OSH-20L-DEFAULT', '2026-05-01', NULL, 780000.00, 'Thiết bị không có hạn sử dụng'),
(10, 8, 1, 'RD-BAT-DEFAULT', '2026-05-01', NULL, 420000.00, 'Vật tư không có hạn sử dụng');

-- Ton kho hien tai theo kho & lo (Bao gom SP0007 ton 2 < min_stock_level 3 de test canh bao)
INSERT INTO `warehouse_stocks` (`warehouse_id`, `product_id`, `batch_id`, `quantity`) VALUES
(1, 1, 1, 1450.0000),
(1, 2, 2, 1000.0000),
(1, 3, 3, 12.0000),
(2, 3, 4, 40.0000),
(2, 4, 5, 35.0000),
(2, 5, 6, 3.0000),
(2, 5, 7, 25.0000),
(2, 6, 8, 500.0000),
(1, 7, 9, 2.0000),
(1, 8, 10, 12.0000);

-- Phieu nhap hang mau da xac nhan
INSERT INTO `purchase_receipts` (`id`, `receipt_code`, `store_id`, `warehouse_id`, `supplier_id`, `receipt_date`, `status`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `paid_amount`, `debt_amount`, `payment_status`, `note`, `created_by`, `confirmed_by`, `confirmed_at`) VALUES
(1, 'PN-20261201-001', 1, 1, 1, '2026-12-01 09:30:00', 'confirmed', 25700000.00, 0.00, 0.00, 25700000.00, 13700000.00, 12000000.00, 'partial', 'Nhập phân bón đầu vụ Đông Xuân', 4, 2, '2026-12-01 09:45:00');

INSERT INTO `purchase_details` (`purchase_receipt_id`, `product_id`, `unit_id`, `batch_id`, `batch_code`, `manufacture_date`, `expiry_date`, `quantity`, `conversion_rate`, `base_quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 2, 1, 'BD-NPK-2601', '2026-06-01', '2028-06-01', 20.0000, 50.0000, 1000.0000, 725000.00, 14500000.00),
(1, 2, 2, 2, 'CM-URE-2605', '2026-07-15', '2028-07-15', 20.0000, 50.0000, 1000.0000, 560000.00, 11200000.00);

INSERT INTO `purchase_payments` (`purchase_receipt_id`, `cash_account_id`, `payment_method`, `amount`, `payment_date`, `note`, `created_by`) VALUES
(1, 1, 'cash', 13700000.00, '2026-12-01 09:45:00', 'Thanh toán trước tiền mặt khi nhận phân bón', 5);

-- Hoa don ban hang mau da hoan tat (ban 5 Bao NPK + 2 Chai Amistar cho anh Hung, thu 2.000.000, no 2.380.000)
INSERT INTO `sales` (`id`, `invoice_code`, `store_id`, `warehouse_id`, `customer_id`, `sale_date`, `status`, `subtotal`, `item_discount_total`, `discount_type`, `discount_value`, `discount_amount`, `tax_percent`, `tax_amount`, `total_amount`, `total_cost`, `paid_amount`, `debt_amount`, `change_amount`, `payment_status`, `payment_method`, `note`, `created_by`) VALUES
(1, 'HD-20261202-001', 1, 1, 2, '2026-12-02 14:20:00', 'completed', 4380000.00, 0.00, 'amount', 0.00, 0.00, 0.00, 0.00, 4380000.00, 3809000.00, 2000000.00, 2380000.00, 0.00, 'partial', 'cash', 'Khách hẹn thu hoạch lúa Đông Xuân thanh toán phần còn lại', 3);

INSERT INTO `sale_details` (`sale_id`, `product_id`, `unit_id`, `batch_id`, `quantity`, `conversion_rate`, `base_quantity`, `unit_price`, `cost_price`, `line_total`, `line_cost`) VALUES
(1, 1, 2, 1, 5.0000, 50.0000, 250.0000, 830000.00, 14500.00, 4150000.00, 3625000.00),
(1, 3, 3, 3, 2.0000, 1.0000, 2.0000, 115000.00, 92000.00, 230000.00, 184000.00);

INSERT INTO `sale_payments` (`sale_id`, `cash_account_id`, `payment_method`, `amount`, `payment_date`, `note`, `created_by`) VALUES
(1, 1, 'cash', 2000000.00, '2026-12-02 14:20:00', 'Khách trả trước tiền mặt tại quầy', 3);

-- The kho lich su (khop voi phieu nhap va hoa don mau)
INSERT INTO `stock_transactions` (`transaction_code`, `warehouse_id`, `product_id`, `batch_id`, `transaction_type`, `reference_type`, `reference_id`, `reference_code`, `quantity_change`, `quantity_before`, `quantity_after`, `unit_cost`, `note`, `created_by`, `created_at`) VALUES
('STK-20261201-001', 1, 1, 1, 'purchase_in', 'purchase_receipts', 1, 'PN-20261201-001', 1000.0000, 700.0000, 1700.0000, 14500.00, 'Nhập kho theo PN-20261201-001', 4, '2026-12-01 09:45:00'),
('STK-20261201-002', 1, 2, 2, 'purchase_in', 'purchase_receipts', 1, 'PN-20261201-001', 1000.0000, 0.0000, 1000.0000, 11200.00, 'Nhập kho theo PN-20261201-001', 4, '2026-12-01 09:45:00'),
('STK-20261202-001', 1, 1, 1, 'sale_out', 'sales', 1, 'HD-20261202-001', -250.0000, 1700.0000, 1450.0000, 14500.00, 'Xuất bán theo HD-20261202-001', 3, '2026-12-02 14:20:00'),
('STK-20261202-002', 1, 3, 3, 'sale_out', 'sales', 1, 'HD-20261202-001', -2.0000, 14.0000, 12.0000, 92000.00, 'Xuất FEFO lô SYN-AMI-2501 theo HD-20261202-001', 3, '2026-12-02 14:20:00');

-- So cai cong no khach hang & NCC
INSERT INTO `customer_debts` (`customer_id`, `transaction_date`, `reference_type`, `reference_id`, `reference_code`, `debit_amount`, `credit_amount`, `balance_before`, `balance_after`, `note`, `created_by`) VALUES
(3, '2026-12-01 08:00:00', 'opening', NULL, 'DK-KH0002', 5000000.00, 0.00, 0.00, 5000000.00, 'Nợ đầu kỳ HTX Nông nghiệp Tân Lập', 5),
(2, '2026-12-02 14:20:00', 'sale', 1, 'HD-20261202-001', 2380000.00, 0.00, 0.00, 2380000.00, 'Phát sinh mua chịu theo hóa đơn HD-20261202-001', 3);

INSERT INTO `supplier_debts` (`supplier_id`, `transaction_date`, `reference_type`, `reference_id`, `reference_code`, `debit_amount`, `credit_amount`, `balance_before`, `balance_after`, `note`, `created_by`) VALUES
(1, '2026-12-01 09:45:00', 'purchase_receipt', 1, 'PN-20261201-001', 12000000.00, 0.00, 0.00, 12000000.00, 'Phát sinh công nợ nhập hàng PN-20261201-001', 4);

-- Chi phi mau
INSERT INTO `expenses` (`id`, `expense_code`, `store_id`, `expense_category_id`, `cash_account_id`, `expense_date`, `amount`, `payment_method`, `recipient`, `description`, `status`, `created_by`) VALUES
(1, 'CP-20261202-001', 1, 2, 1, '2026-12-02 15:30:00', 1200000.00, 'cash', 'Điện lực Châu Thành', 'Thanh toán tiền điện cửa hàng và kho tháng 11/2026', 'confirmed', 5);

-- So quy thu chi mau (So du dau: 50.000.000 -> -13.700.000 -> +2.000.000 -> -1.200.000 = 37.100.000)
INSERT INTO `cash_transactions` (`transaction_code`, `cash_account_id`, `transaction_type`, `category`, `reference_type`, `reference_id`, `reference_code`, `amount`, `balance_before`, `balance_after`, `transaction_date`, `payer_receiver`, `description`, `status`, `created_by`) VALUES
('PC-20261201-001', 1, 'out', 'purchase', 'purchase_receipts', 1, 'PN-20261201-001', 13700000.00, 50000000.00, 36300000.00, '2026-12-01 09:45:00', 'Công ty CP Phân bón Bình Điền', 'Chi thanh toán một phần phiếu nhập PN-20261201-001', 'confirmed', 5),
('PT-20261202-001', 1, 'in', 'sale', 'sales', 1, 'HD-20261202-001', 2000000.00, 36300000.00, 38300000.00, '2026-12-02 14:20:00', 'Nguyễn Văn Hùng', 'Thu tiền bán hàng hóa đơn HD-20261202-001', 'confirmed', 3),
('PC-20261202-002', 1, 'out', 'expense', 'expenses', 1, 'CP-20261202-001', 1200000.00, 38300000.00, 37100000.00, '2026-12-02 15:30:00', 'Điện lực Châu Thành', 'Chi tiền điện tháng 11/2026', 'confirmed', 5);

-- Cai dat he thong mac dinh
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `description`, `updated_by`) VALUES
('store_name', 'Cửa hàng Vật tư Nông nghiệp AGRI STORE', 'store', 'Tên hiển thị trên giao diện và hóa đơn', 1),
('store_phone', '0909 123 456', 'store', 'Số điện thoại cửa hàng', 1),
('store_address', 'Số 128 Quốc lộ 1A, Huyện Châu Thành, Tỉnh Long An', 'store', 'Địa chỉ cửa hàng', 1),
('expiry_warning_days', '30', 'inventory', 'Số ngày cảnh báo sản phẩm sắp hết hạn sử dụng', 1),
('inventory_method', 'FEFO', 'inventory', 'Phương pháp xuất kho ưu tiên hạn sử dụng gần nhất', 1),
('allow_sell_expired', '0', 'pos', 'Cho phép bán hàng đã hết hạn (0: Chặn, 1: Cho phép)', 1),
('default_tax_percent', '0', 'pos', 'Thuế suất VAT mặc định khi bán hàng (%)', 1),
('currency_symbol', '₫', 'general', 'Ký hiệu tiền tệ hiển thị', 1);

-- Nhat ky hoat dong mau
INSERT INTO `audit_logs` (`user_id`, `username`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`) VALUES
(1, 'admin', 'create', 'stores', 1, NULL, JSON_OBJECT('code', 'AGRI01', 'name', 'AGRI STORE'), '127.0.0.1', 'System Seed'),
(4, 'thukho', 'confirm', 'purchase_receipts', 1, JSON_OBJECT('status', 'draft'), JSON_OBJECT('status', 'confirmed', 'total_amount', 25700000), '127.0.0.1', 'System Seed'),
(3, 'banhang', 'create', 'sales', 1, NULL, JSON_OBJECT('invoice_code', 'HD-20261202-001', 'total_amount', 4380000), '127.0.0.1', 'System Seed');

SET FOREIGN_KEY_CHECKS = 1;
