-- nggunung_v2_clean - MVP database schema (Nggunung.id V2)
-- Migration 001-ISOLATED: create a brand-new clean 18-table MVP schema.
-- Import through phpMyAdmin. This MUST run against a NEW database.
-- Stops on CREATE DATABASE if `nggunung_v2_clean` already exists.
-- This script never modifies the original `nggunung_v2` database.
-- It creates a new database and never drops,
-- renames, alters, or imports data into a V1 database.
-- Target: MySQL 8.x / MariaDB with InnoDB and CHECK constraint support.
--
-- Stock design:
-- * total_units and maintenance_units are the persisted inventory counters.
-- * Date-specific allocated/rented units are derived from booking_allocations.
-- * Availability = total_units - maintenance_units - active overlapping allocations.
-- * A component package allocates both its package capacity and its components.
-- * An ongoing booking blocks its allocations until Staff verifies full return.
--
-- Return design:
-- * One booking is returned all at once.
-- * Every booking allocation must have one return item with returned_units
--   equal to allocated_units. The application enforces this in one transaction.
-- * Damaged units move into maintenance and remain unavailable until Staff
--   verifies that they are fit for rental.

CREATE DATABASE `nggunung_v2_clean`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nggunung_v2_clean`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

-- 01. USERS
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user','staff','admin') NOT NULL DEFAULT 'user',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_active` (`role`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 02. CATEGORIES
CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_active_order` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 03. PRODUCTS
CREATE TABLE `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED DEFAULT NULL,
  `product_type` ENUM('item','package') NOT NULL,
  `stock_mode` ENUM('direct','components') NOT NULL DEFAULT 'direct',
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `daily_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_catalog` (`status`,`category_id`,`product_type`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_products_item_direct`
    CHECK (`product_type` = 'package' OR `stock_mode` = 'direct')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 04. PRODUCT IMAGES
CREATE TABLE `product_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(160) NOT NULL DEFAULT '',
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_order` (`product_id`,`sort_order`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 05. PACKAGE COMPONENTS
CREATE TABLE `package_components` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `package_product_id` BIGINT UNSIGNED NOT NULL,
  `component_product_id` BIGINT UNSIGNED NOT NULL,
  `units_per_package` SMALLINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_package_component` (`package_product_id`,`component_product_id`),
  KEY `idx_package_components_component` (`component_product_id`),
  -- ON UPDATE RESTRICT: MariaDB >= 10.5 / MySQL 8 menolak CHECK pada kolom FK yang memakai CASCADE.
  CONSTRAINT `fk_package_components_package` FOREIGN KEY (`package_product_id`)
    REFERENCES `products` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_package_components_item` FOREIGN KEY (`component_product_id`)
    REFERENCES `products` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `chk_package_components_quantity` CHECK (`units_per_package` >= 1),
  CONSTRAINT `chk_package_components_not_self`
    CHECK (`package_product_id` <> `component_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Application validation: package_product_id must be a package;
-- component_product_id must be an item. Nested packages are not allowed.

-- 06. ARTICLES
CREATE TABLE `articles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_id` BIGINT UNSIGNED DEFAULT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `excerpt` TEXT DEFAULT NULL,
  `body` LONGTEXT NOT NULL,
  `cover_image_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `published_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_articles_slug` (`slug`),
  KEY `idx_articles_status_published` (`status`,`published_at`),
  CONSTRAINT `fk_articles_author` FOREIGN KEY (`author_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 07. INVENTORY
CREATE TABLE `inventory` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `total_units` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `maintenance_units` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_product` (`product_id`),
  CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_inventory_maintenance`
    CHECK (`maintenance_units` <= `total_units`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- For component packages, total_units is the package capacity ceiling.
-- Physical maintenance is counted on component item inventory rows.


-- 08. BOOKINGS
CREATE TABLE `bookings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(24) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `quantity` TINYINT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `duration_days` TINYINT UNSIGNED NOT NULL,
  `daily_price_snapshot` BIGINT UNSIGNED NOT NULL,
  `total_price` BIGINT UNSIGNED NOT NULL,
  `status` ENUM(
    'pending','confirmed','cancellation_pending','ongoing','completed','cancelled'
  ) NOT NULL DEFAULT 'pending',
  `payment_status` ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `payment_expires_at` DATETIME DEFAULT NULL,
  `return_due_at` DATETIME NOT NULL,
  `grace_deadline_at` DATETIME NOT NULL,
  `picked_up_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookings_code` (`booking_code`),
  KEY `idx_bookings_user_status` (`user_id`,`status`,`created_at`),
  KEY `idx_bookings_status_expiry` (`status`,`payment_status`,`payment_expires_at`),
  KEY `idx_bookings_dates` (`start_date`,`end_date`),
  KEY `idx_bookings_product_status` (`product_id`,`status`),
  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_bookings_quantity` CHECK (`quantity` BETWEEN 1 AND 10),
  CONSTRAINT `chk_bookings_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `chk_bookings_duration` CHECK (`duration_days` BETWEEN 1 AND 30),
  CONSTRAINT `chk_bookings_pending_expiry`
    CHECK (`status` <> 'pending' OR `payment_expires_at` IS NOT NULL),
  CONSTRAINT `chk_bookings_pending_unpaid`
    CHECK (`status` <> 'pending' OR `payment_status` = 'unpaid')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PHP must validate:
-- duration_days = DATEDIFF(end_date, start_date) + 1.
-- total_price = daily_price_snapshot * quantity * duration_days.
-- start_date is not before today and no more than 365 days ahead.
-- return_due_at is end_date at 17:00 Asia/Jakarta converted to UTC.
-- grace_deadline_at is one hour later, also stored in UTC.

-- 09. BOOKING CONTACTS
CREATE TABLE `booking_contacts` (
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `contact_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  CONSTRAINT `fk_booking_contacts_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_booking_contact_method`
    CHECK (`email` IS NOT NULL OR `phone` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. BOOKING ALLOCATIONS
CREATE TABLE `booking_allocations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `inventory_id` BIGINT UNSIGNED NOT NULL,
  `allocation_role` ENUM('primary','component') NOT NULL DEFAULT 'primary',
  `source_component_id` BIGINT UNSIGNED DEFAULT NULL,
  `units_per_booking_unit` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `allocated_units` SMALLINT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `released_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_inventory_allocation` (`booking_id`,`inventory_id`),
  KEY `idx_allocations_inventory_dates`
    (`inventory_id`,`start_date`,`end_date`,`released_at`),
  KEY `idx_allocations_booking_release` (`booking_id`,`released_at`),
  CONSTRAINT `fk_allocations_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_allocations_inventory` FOREIGN KEY (`inventory_id`)
    REFERENCES `inventory` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  -- RESTRICT (bukan SET NULL): baris komponen wajib punya source_component_id (lihat CHECK di bawah),
  -- dan MariaDB >= 10.5 / MySQL 8 menolak CHECK pada kolom FK yang memakai CASCADE/SET NULL.
  CONSTRAINT `fk_allocations_package_component` FOREIGN KEY (`source_component_id`)
    REFERENCES `package_components` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `chk_allocations_units`
    CHECK (`units_per_booking_unit` >= 1 AND `allocated_units` >= 1),
  CONSTRAINT `chk_allocations_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `chk_allocations_role_source`
    CHECK (
      (`allocation_role` = 'primary' AND `source_component_id` IS NULL)
      OR
      (`allocation_role` = 'component' AND `source_component_id` IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inclusive overlap:
-- allocation.start_date <= requested_end AND allocation.end_date >= requested_start.
-- Count unreleased allocations for pending (only while not expired), confirmed,
-- cancellation_pending, and ongoing bookings.
-- An ongoing booking blocks future dates until Staff verifies the full return.
-- Expire pending unpaid bookings on the critical path and through a scheduler.

-- 11. BOOKING CODE SEQUENCES
CREATE TABLE `booking_code_sequences` (
  `booking_date` DATE NOT NULL,
  `last_number` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_date`),
  CONSTRAINT `chk_booking_sequence_limit` CHECK (`last_number` <= 9999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Generate NGG-YYYYMMDD-#### in a transaction:
-- create the date row if absent, SELECT it FOR UPDATE, increment the number,
-- then build the code. Handle the daily 9999 limit explicitly.

-- 12. CANCELLATION REQUESTS
CREATE TABLE `cancellation_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `review_note` TEXT DEFAULT NULL,
  `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cancellation_booking_status` (`booking_id`,`status`),
  CONSTRAINT `fk_cancellation_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cancellation_requester` FOREIGN KEY (`requested_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cancellation_reviewer` FOREIGN KEY (`reviewed_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Only one pending cancellation request may exist for a booking at a time.
-- A pending request does not release any inventory allocation.

-- 13. BOOKING EVENTS
CREATE TABLE `booking_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `actor_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `event_type` VARCHAR(60) NOT NULL,
  `from_status` VARCHAR(30) DEFAULT NULL,
  `to_status` VARCHAR(30) DEFAULT NULL,
  `payload` JSON DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_booking_events_booking_time` (`booking_id`,`created_at`),
  KEY `idx_booking_events_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_booking_events_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_events_actor` FOREIGN KEY (`actor_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 14. RETURN APPOINTMENTS
CREATE TABLE `return_appointments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `scheduled_at` DATETIME NOT NULL,
  `agreed_by_staff_id` BIGINT UNSIGNED NOT NULL,
  `note` TEXT DEFAULT NULL,
  `status` ENUM('scheduled','cancelled','fulfilled') NOT NULL DEFAULT 'scheduled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_return_appointments_booking_status` (`booking_id`,`status`),
  KEY `idx_return_appointments_scheduled` (`scheduled_at`,`status`),
  CONSTRAINT `fk_return_appointments_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_return_appointments_staff` FOREIGN KEY (`agreed_by_staff_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Regular opening hours: 08:00-17:00 Asia/Jakarta.
-- A return from 17:00 to 18:00 requires a special appointment agreed by Staff.
-- Validate the Staff role and local-time window in the application.

-- 15. BOOKING RETURNS
CREATE TABLE `booking_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `return_appointment_id` BIGINT UNSIGNED DEFAULT NULL,
  `received_by_staff_id` BIGINT UNSIGNED NOT NULL,
  `received_at` DATETIME NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_returns_booking` (`booking_id`),
  CONSTRAINT `fk_booking_returns_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `bookings` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_returns_appointment` FOREIGN KEY (`return_appointment_id`)
    REFERENCES `return_appointments` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_returns_staff` FOREIGN KEY (`received_by_staff_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. BOOKING RETURN ITEMS
CREATE TABLE `booking_return_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_return_id` BIGINT UNSIGNED NOT NULL,
  `booking_allocation_id` BIGINT UNSIGNED NOT NULL,
  `returned_units` SMALLINT UNSIGNED NOT NULL,
  `damaged_units` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `condition_notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_return_allocation` (`booking_return_id`,`booking_allocation_id`),
  KEY `idx_return_items_allocation` (`booking_allocation_id`),
  CONSTRAINT `fk_return_items_return` FOREIGN KEY (`booking_return_id`)
    REFERENCES `booking_returns` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_return_items_allocation` FOREIGN KEY (`booking_allocation_id`)
    REFERENCES `booking_allocations` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_return_items_units`
    CHECK (`returned_units` >= 1 AND `damaged_units` <= `returned_units`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- All-at-once rule: the return transaction must include every allocation
-- exactly once, with returned_units equal to allocated_units. This cross-table
-- rule must be checked in PHP while the booking and allocations are locked.

-- 17. MAINTENANCE RECORDS
CREATE TABLE `maintenance_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_id` BIGINT UNSIGNED NOT NULL,
  `booking_return_item_id` BIGINT UNSIGNED DEFAULT NULL,
  `quantity` SMALLINT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  `opened_by_user_id` BIGINT UNSIGNED NOT NULL,
  `resolved_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `opened_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME DEFAULT NULL,
  `resolution_note` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_maintenance_return_item` (`booking_return_item_id`),
  KEY `idx_maintenance_inventory_status` (`inventory_id`,`status`),
  CONSTRAINT `fk_maintenance_inventory` FOREIGN KEY (`inventory_id`)
    REFERENCES `inventory` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_maintenance_return_item` FOREIGN KEY (`booking_return_item_id`)
    REFERENCES `booking_return_items` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_maintenance_opened_by` FOREIGN KEY (`opened_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_maintenance_resolved_by` FOREIGN KEY (`resolved_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_maintenance_quantity` CHECK (`quantity` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- When damaged units enter maintenance, update inventory.maintenance_units
-- and insert a maintenance record in the same transaction.
-- When resolved, reduce maintenance_units only after Staff verifies fitness.

-- 18. INVENTORY MOVEMENTS
CREATE TABLE `inventory_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_id` BIGINT UNSIGNED NOT NULL,
  `movement_type` ENUM(
    'stock_added','stock_removed','maintenance_opened',
    'maintenance_resolved','adjustment'
  ) NOT NULL,
  `delta_total` INT NOT NULL DEFAULT 0,
  `delta_maintenance` INT NOT NULL DEFAULT 0,
  `reference_type` VARCHAR(40) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `actor_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventory_movements_inventory_time` (`inventory_id`,`created_at`),
  KEY `idx_inventory_movements_reference` (`reference_type`,`reference_id`),
  CONSTRAINT `fk_inventory_movements_inventory` FOREIGN KEY (`inventory_id`)
    REFERENCES `inventory` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_inventory_movements_actor` FOREIGN KEY (`actor_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_inventory_movements_delta`
    CHECK (`delta_total` <> 0 OR `delta_maintenance` <> 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No sample products, prices, stock, accounts, articles, photos, ratings,
-- testimonials, or business contacts are seeded. Insert verified business
-- data only after the schema has been imported.
--
-- Post-import checks:
-- 1. Select the database named `nggunung_v2`.
-- 2. Confirm all 18 tables exist and use InnoDB.
-- 3. Confirm the V1 database and tables remain unchanged.
-- 4. Confirm that the previous `nggunung_v2` database remains unchanged.
