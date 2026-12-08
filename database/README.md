# Database Nggunung.id V2

MariaDB/MySQL (InnoDB, utf8mb4). Semua waktu disimpan dalam UTC dan ditampilkan dalam WIB.

## Urutan migrasi untuk instalasi baru

| File | Isi |
|---|---|
| `migrations/001_existing_schema.sql` | Membuat database `nggunung_v2_clean` dan 18 tabel inti (pengguna, katalog, stok, booking, alokasi stok, pembatalan, pengembalian, perawatan, artikel) |
| `migrations/005_phase5c23.sql` | `staff_audit_logs` (catatan tindakan petugas) dan `replacement_cases` (kewajiban penggantian unit) |
| `migrations/006_phase6a_rate_limit.sql` | `login_rate_limits` (pembatasan percobaan login) |
| `migrations/007_phase7b614_damage_loss.sql` | Kolom `missing_units` dan constraint unit hilang |
| `migrations/002_...sql` | Riwayat fase 5C lama. **Tidak perlu** untuk instalasi baru (digantikan 005) |

Setelah migrasi, jalankan dari folder proyek:

```bash
php tools/upgrade-clean-db.php --check      # harus "Tidak ada perubahan"
php tools/set-demo-accounts.php --apply     # 3 akun demo wajib UAS
php tools/seed-katalog.php --apply          # 6 kategori, 16 alat, 3 paket + foto
```

## Alat bantu (`tools/`, hanya CLI)

| Skrip | Fungsi |
|---|---|
| `upgrade-clean-db.php` | Menyelaraskan database lama dengan skema final. Idempoten, `--check` dulu lalu `--apply` |
| `set-demo-accounts.php` | Membuat/menyesuaikan akun `admin@demo.test`, `staff@demo.test`, `user@demo.test` |
| `seed-katalog.php` | Mengisi katalog lewat aturan InventoryManager aplikasi, mendaftarkan foto produk |
| `expire-unpaid-phase4b.php` | Membatalkan booking pending yang melewati batas bayar (juga dijalankan otomatis saat katalog dibuka) |

## Catatan kompatibilitas hosting

MariaDB 10.5+ dan MySQL 8 menolak CHECK constraint pada kolom FK yang memakai `ON UPDATE CASCADE`/`ON DELETE SET NULL`.
Karena itu FK komponen paket memakai `RESTRICT`. Database lama dari XAMPP (MariaDB 10.4) diselaraskan oleh
`upgrade-clean-db.php --apply` sebelum di-export ke hosting.
