-- NGGUNUNG.ID V2 ONLY. Jalankan setelah ekspor backup database.
-- Jangan jalankan pada database V1 atau database uji lain.
-- Di phpMyAdmin: pilih database `nggunung_v2_clean` lebih dahulu.
-- Tidak menggunakan CREATE DATABASE, DROP, atau USE.
CREATE TABLE IF NOT EXISTS `staff_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` BIGINT UNSIGNED NOT NULL,
  `action` VARCHAR(60) NOT NULL,
  `target_type` VARCHAR(32) NOT NULL,
  `target_id` BIGINT UNSIGNED NOT NULL,
  `details` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_staff_audit_actor_time` (`actor_user_id`,`created_at`),
  KEY `idx_staff_audit_target` (`target_type`,`target_id`),
  CONSTRAINT `fk_staff_audit_actor` FOREIGN KEY (`actor_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `maintenance_replacement_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `maintenance_record_id` BIGINT UNSIGNED NOT NULL,
  `quantity` SMALLINT UNSIGNED NOT NULL,
  `status` ENUM('requested','received') NOT NULL DEFAULT 'requested',
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL,
  `request_note` TEXT NOT NULL,
  `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `received_note` TEXT DEFAULT NULL,
  `received_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_maintenance_replacement_once` (`maintenance_record_id`),
  KEY `idx_replacement_status` (`status`,`requested_at`),
  CONSTRAINT `fk_replacement_maintenance` FOREIGN KEY (`maintenance_record_id`)
    REFERENCES `maintenance_records` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_replacement_requested_by` FOREIGN KEY (`requested_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_replacement_received_by` FOREIGN KEY (`received_by_user_id`)
    REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_replacement_quantity` CHECK (`quantity` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
