-- Fase 7B-6.14 - HANYA database V2 yang sudah dibackup.
-- Periksa database terpilih dengan SELECT DATABASE(); sebelum menjalankan.
-- Perubahan satu arah: wajib backup sebelum migrasi.
-- CATATAN FINAL: lebih aman jalankan tools/upgrade-clean-db.php (idempoten).
-- DROP CHECK tidak dikenal MariaDB (XAMPP); pakai DROP CONSTRAINT.
ALTER TABLE booking_return_items
  ADD COLUMN missing_units SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER damaged_units;
ALTER TABLE maintenance_records
  ADD COLUMN missing_units SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER quantity;
-- Aturan lama mengharuskan setidaknya 1 unit kembali. Dalam kasus 100% hilang, 0 valid.
ALTER TABLE booking_return_items DROP CONSTRAINT chk_return_items_units;
ALTER TABLE booking_return_items
  ADD CONSTRAINT chk_return_items_units CHECK
    (damaged_units <= returned_units AND returned_units + missing_units >= 1);
ALTER TABLE maintenance_records
  ADD CONSTRAINT chk_maintenance_missing CHECK (missing_units <= quantity);
