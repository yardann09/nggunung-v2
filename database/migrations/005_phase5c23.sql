-- Fase 5C2-5C3: hanya database V2; jalankan dengan database yang telah dipilih secara eksplisit.
CREATE TABLE IF NOT EXISTS `staff_audit_logs` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 `actor_user_id` BIGINT UNSIGNED NOT NULL,
 `action` VARCHAR(64) NOT NULL,
 `target_type` VARCHAR(40) NOT NULL,
 `target_id` BIGINT UNSIGNED NOT NULL,
 `details` TEXT NOT NULL,
 `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY `idx_audit_actor` (`actor_user_id`,`created_at`),
 CONSTRAINT `fk_staff_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `replacement_cases` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 `maintenance_record_id` BIGINT UNSIGNED NOT NULL,
 `quantity` SMALLINT UNSIGNED NOT NULL,
 `reason` TEXT NOT NULL,
 `status` ENUM('requested','received','cancelled') NOT NULL DEFAULT 'requested',
 `created_by_user_id` BIGINT UNSIGNED NOT NULL,
 `closed_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
 `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 `closed_at` DATETIME DEFAULT NULL,
 `resolution_note` TEXT DEFAULT NULL,
 UNIQUE KEY `uq_replacement_maintenance` (`maintenance_record_id`),
 CONSTRAINT `fk_replacement_maintenance` FOREIGN KEY (`maintenance_record_id`) REFERENCES `maintenance_records` (`id`) ON DELETE RESTRICT,
 CONSTRAINT `fk_replacement_created` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
 CONSTRAINT `fk_replacement_closed` FOREIGN KEY (`closed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
 CONSTRAINT `chk_replacement_quantity` CHECK (`quantity` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
