<?php
declare(strict_types=1);

/**
 * Penyelaras skema database V2 untuk versi final (UAS).
 *
 * Membawa database `nggunung_v2_clean` ke skema yang dibutuhkan kode Fase 7B:
 *   - tabel login_rate_limits (migrasi 006),
 *   - tabel staff_audit_logs dan replacement_cases (migrasi 005),
 *   - kolom missing_units + constraint unit hilang (migrasi 007, Fase 7B-6.14),
 *   - FK komponen paket menjadi RESTRICT supaya hasil export bisa diimpor di hosting
 *     (MariaDB >= 10.5 / MySQL 8 menolak CHECK pada kolom FK yang memakai CASCADE/SET NULL).
 *
 * Aman dijalankan berulang: setiap langkah hanya dikerjakan bila belum ada.
 * Tidak menghapus tabel, tidak menghapus data, tidak menyentuh database V1.
 *
 * Pemakaian (dari folder proyek):
 *   C:\xampp\php\php.exe tools\upgrade-clean-db.php --check   (baca saja)
 *   C:\xampp\php\php.exe tools\upgrade-clean-db.php --apply   (setelah backup/export DB)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$mode = $argv[1] ?? '--check';
if (!in_array($mode, ['--check', '--apply'], true)) {
    fwrite(STDERR, "Penggunaan: php tools/upgrade-clean-db.php [--check|--apply]\n");
    exit(2);
}
$apply = $mode === '--apply';

try {
    $db = Database::connection();
    $schema = (string)$db->query('SELECT DATABASE()')->fetchColumn();
    if (!Database::isAllowedName((string)$schema)) {
        throw new RuntimeException('DB guard: hanya database V2 yang diizinkan; terdeteksi ' . $schema);
    }
    echo "Database: {$schema}\n";
    echo "Server  : " . (string)$db->query('SELECT VERSION()')->fetchColumn() . "\n";
    echo "Mode    : " . ($apply ? 'APPLY (mengubah struktur)' : 'CHECK (baca saja)') . "\n\n";

    $tableExists = static function (string $table) use ($db, $schema): bool {
        $st = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $st->execute([$schema, $table]);
        return (int)$st->fetchColumn() > 0;
    };
    $columnExists = static function (string $table, string $column) use ($db, $schema): bool {
        $st = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$schema, $table, $column]);
        return (int)$st->fetchColumn() > 0;
    };
    $checkClause = static function (string $table, string $name) use ($db, $schema): ?string {
        try {
            // MariaDB (XAMPP) menyimpan TABLE_NAME langsung di CHECK_CONSTRAINTS.
            $st = $db->prepare('SELECT CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?');
            $st->execute([$schema, $table, $name]);
            $v = $st->fetchColumn();
            return $v === false ? null : (string)$v;
        } catch (PDOException) {
            // MySQL 8 tidak punya kolom TABLE_NAME di CHECK_CONSTRAINTS.
        }
        $st = $db->prepare(
            'SELECT cc.CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS cc
             JOIN information_schema.TABLE_CONSTRAINTS tc
               ON tc.CONSTRAINT_SCHEMA = cc.CONSTRAINT_SCHEMA AND tc.CONSTRAINT_NAME = cc.CONSTRAINT_NAME
             WHERE cc.CONSTRAINT_SCHEMA = ? AND tc.TABLE_NAME = ? AND cc.CONSTRAINT_NAME = ? AND tc.CONSTRAINT_TYPE = \'CHECK\''
        );
        $st->execute([$schema, $table, $name]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string)$v;
    };
    $constraintNameUsed = static function (string $name) use ($db, $schema): bool {
        $st = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND CONSTRAINT_NAME = ?');
        $st->execute([$schema, $name]);
        return (int)$st->fetchColumn() > 0;
    };

    // 1. Tabel inti dari skema 001 wajib sudah ada; jika tidak, ini bukan database V2 yang benar.
    $core = ['users', 'categories', 'products', 'product_images', 'package_components', 'articles', 'inventory',
        'bookings', 'booking_contacts', 'booking_allocations', 'booking_code_sequences', 'cancellation_requests',
        'booking_events', 'return_appointments', 'booking_returns', 'booking_return_items', 'maintenance_records',
        'inventory_movements'];
    $missingCore = array_values(array_filter($core, static fn(string $t): bool => !$tableExists($t)));
    if ($missingCore !== []) {
        throw new RuntimeException('Tabel inti tidak ditemukan: ' . implode(', ', $missingCore) . '. Hentikan; ini bukan skema V2 lengkap.');
    }
    echo "[OK]   18 tabel inti skema 001 tersedia\n";

    $steps = [];

    // 2. Migrasi 006: pembatasan percobaan login.
    if (!$tableExists('login_rate_limits')) {
        $steps[] = ['Buat tabel login_rate_limits (006)', [
            "CREATE TABLE IF NOT EXISTS login_rate_limits (
              scope VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              identity_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
              window_started_at DATETIME(6) NOT NULL,
              last_failed_at DATETIME(6) NULL,
              PRIMARY KEY (scope, identity_hash),
              INDEX idx_login_rate_window (window_started_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ]];
    } else {
        echo "[OK]   login_rate_limits sudah ada\n";
    }

    // 3. Migrasi 005: audit Staff/Admin.
    if (!$tableExists('staff_audit_logs')) {
        $steps[] = ['Buat tabel staff_audit_logs (005)', [
            "CREATE TABLE IF NOT EXISTS `staff_audit_logs` (
             `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
             `actor_user_id` BIGINT UNSIGNED NOT NULL,
             `action` VARCHAR(64) NOT NULL,
             `target_type` VARCHAR(40) NOT NULL,
             `target_id` BIGINT UNSIGNED NOT NULL,
             `details` TEXT NOT NULL,
             `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
             KEY `idx_audit_actor` (`actor_user_id`,`created_at`),
             CONSTRAINT `fk_staff_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ]];
    } else {
        echo "[OK]   staff_audit_logs sudah ada\n";
    }

    // 4. Migrasi 005: penggantian unit (dipakai MaintenanceManager aktif).
    if (!$tableExists('replacement_cases')) {
        // Nama FK dibuat unik supaya tidak bentrok dengan tabel lama maintenance_replacement_requests (002).
        $fk = $constraintNameUsed('fk_replacement_maintenance') ? 'fk_repl_case_' : 'fk_replacement_';
        $steps[] = ['Buat tabel replacement_cases (005)', [
            "CREATE TABLE IF NOT EXISTS `replacement_cases` (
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
             CONSTRAINT `{$fk}maintenance` FOREIGN KEY (`maintenance_record_id`) REFERENCES `maintenance_records` (`id`) ON DELETE RESTRICT,
             CONSTRAINT `{$fk}created` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
             CONSTRAINT `{$fk}closed` FOREIGN KEY (`closed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
             CONSTRAINT `chk_replacement_case_quantity` CHECK (`quantity` >= 1)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ]];
    } else {
        echo "[OK]   replacement_cases sudah ada\n";
    }

    // 5. Migrasi 007 (7B-6.14): kolom unit hilang.
    if (!$columnExists('booking_return_items', 'missing_units')) {
        $steps[] = ['Tambah kolom booking_return_items.missing_units (007)', [
            'ALTER TABLE booking_return_items ADD COLUMN missing_units SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER damaged_units',
        ]];
    } else {
        echo "[OK]   booking_return_items.missing_units sudah ada\n";
    }
    if (!$columnExists('maintenance_records', 'missing_units')) {
        $steps[] = ['Tambah kolom maintenance_records.missing_units (007)', [
            'ALTER TABLE maintenance_records ADD COLUMN missing_units SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER quantity',
        ]];
    } else {
        echo "[OK]   maintenance_records.missing_units sudah ada\n";
    }

    // 6. Constraint 007: unit kembali boleh 0 bila seluruhnya hilang.
    $returnCheck = $checkClause('booking_return_items', 'chk_return_items_units');
    if ($returnCheck === null || !str_contains($returnCheck, 'missing_units')) {
        $sql = [];
        if ($returnCheck !== null) {
            $sql[] = 'ALTER TABLE booking_return_items DROP CONSTRAINT chk_return_items_units';
        }
        $sql[] = 'ALTER TABLE booking_return_items ADD CONSTRAINT chk_return_items_units CHECK '
            . '(damaged_units <= returned_units AND returned_units + missing_units >= 1)';
        $steps[] = ['Perbarui CHECK chk_return_items_units (007)', $sql];
    } else {
        echo "[OK]   CHECK chk_return_items_units sudah versi unit hilang\n";
    }
    if ($checkClause('maintenance_records', 'chk_maintenance_missing') === null) {
        $steps[] = ['Tambah CHECK chk_maintenance_missing (007)', [
            'ALTER TABLE maintenance_records ADD CONSTRAINT chk_maintenance_missing CHECK (missing_units <= quantity)',
        ]];
    } else {
        echo "[OK]   CHECK chk_maintenance_missing sudah ada\n";
    }

    // 7. Kompatibilitas hosting (MariaDB >= 10.5 / MySQL 8): kolom yang dipakai CHECK tidak boleh
    //    memakai FK ON UPDATE CASCADE / ON DELETE SET NULL. Tanpa ini, file export dari XAMPP
    //    gagal diimpor di hosting. Id tidak pernah diubah, jadi RESTRICT tidak mengubah perilaku aplikasi.
    $fkRules = static function (string $name) use ($db, $schema): ?array {
        $st = $db->prepare('SELECT TABLE_NAME, UPDATE_RULE, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND CONSTRAINT_NAME = ?');
        $st->execute([$schema, $name]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    };
    $hostingFks = [
        'fk_package_components_package'    => ['package_components', 'package_product_id', 'products'],
        'fk_package_components_item'       => ['package_components', 'component_product_id', 'products'],
        'fk_allocations_package_component' => ['booking_allocations', 'source_component_id', 'package_components'],
    ];
    foreach ($hostingFks as $name => [$table, $column, $ref]) {
        $rules = $fkRules($name);
        if ($rules !== null && $rules['UPDATE_RULE'] === 'RESTRICT' && $rules['DELETE_RULE'] === 'RESTRICT') {
            echo "[OK]   FK {$name} sudah RESTRICT (siap hosting)\n";
            continue;
        }
        $sql = [];
        if ($rules !== null) {
            $sql[] = "ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`";
        }
        $sql[] = "ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$ref}` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT";
        $steps[] = ["Ubah FK {$name} menjadi RESTRICT (kompatibel hosting)", $sql];
    }

    if ($steps === []) {
        echo "\nSELESAI: skema sudah sesuai kode final. Tidak ada perubahan.\n";
        exit(0);
    }

    echo "\nPerlu " . count($steps) . " langkah:\n";
    foreach ($steps as $i => [$label]) {
        echo '  ' . ($i + 1) . ". {$label}\n";
    }
    if (!$apply) {
        echo "\nCHECK ONLY: belum ada perubahan. Export database dulu, lalu jalankan dengan --apply.\n";
        exit(0);
    }

    echo "\n";
    foreach ($steps as $i => [$label, $statements]) {
        foreach ($statements as $sql) {
            $db->exec($sql);
        }
        echo '[DONE] ' . ($i + 1) . ". {$label}\n";
    }
    echo "\nSELESAI: skema diperbarui. Jalankan --check sekali lagi; hasilnya harus 'Tidak ada perubahan'.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "\nERROR " . get_class($e) . ': ' . $e->getMessage() . "\n");
    fwrite(STDERR, "Langkah yang sudah [DONE] tetap tersimpan; perbaiki penyebabnya lalu jalankan --check lagi.\n");
    exit(1);
}
