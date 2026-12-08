-- Fase 6A - pembatasan login berbasis database.
-- HANYA jalankan pada database V2 (contoh: nggunung_v2_clean).
-- Pilih database nggunung_v2_clean secara eksplisit di phpMyAdmin
-- sebelum mengeksekusi. File tidak memuat USE/DROP/ALTER data transaksi.
-- Bukan bagian dari database V1.
CREATE TABLE IF NOT EXISTS login_rate_limits (
  scope VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  identity_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME(6) NOT NULL,
  last_failed_at DATETIME(6) NULL,
  PRIMARY KEY (scope, identity_hash),
  INDEX idx_login_rate_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
