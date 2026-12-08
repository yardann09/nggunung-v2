# Fase 7B-6.16 — Expired Unpaid 30 Menit

**Sasaran:** memproses booking `pending/unpaid` yang sudah melewati `payment_expires_at`, melepas `booking_allocations`, dan mencatat event `booking_expired`. Menggunakan **model `BookingLifecycle` yang sudah ada**; tidak mengubah logika reservasi, model, atau struktur database.

## Batas sumber dan keamanan

Patch disusun dari source referensi arsip proyek yang tersedia dan screenshot source pengguna. Source lokal pengguna tidak dapat diakses langsung, jadi pemasang menggunakan pencarian titik penyisipan dan gagal tertutup bila struktur berbeda. **Jangan timpa `public/index.php` secara manual dari arsip lama.** Skrip CLI secara eksplisit hanya mengizinkan database `nggunung_v2_http_test` (tidak boleh V1/produksi). Bila `Database::connection()` mengarah ke database lain, CLI akan berhenti.

## Pasang pada V2 saja

1. Backup proyek V2 dan **Export database** `nggunung_v2_http_test` dari phpMyAdmin.
2. Ekstrak ZIP; salin **folder `tools`** dari ZIP ke `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` (buat folder tools jika belum ada). Tidak ada file lama yang perlu ditimpa.
3. Di VS Code PowerShell, jalankan satu per satu:

```powershell
cd "C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW"
C:\xampp\php\php.exe tools\install-phase7b616.php --check
C:\xampp\php\php.exe tools\install-phase7b616.php --apply
C:\xampp\php\php.exe -l public\index.php
C:\xampp\php\php.exe tools\expire-unpaid-phase4b.php check
```

4. **Periksa hasil mode check**. Saat siap mengubah database uji, jalankan sekali:

```powershell
C:\xampp\php\php.exe tools\expire-unpaid-phase4b.php run 50
C:\xampp\php\php.exe tools\expire-unpaid-phase4b.php check
```

5. Jika masih ada booking due (lebih dari 50), jalankan kembali `run 50` sesuai kebutuhan, tanpa script destructive.
6. Buka katalog/produk/checkout: hook akan memproses paling banyak 50 booking kedaluwarsa tiap GET. Ini oportunistik, **bukan scheduler otomatis**. Agar expiry juga terjadi tanpa kunjungan, gunakan Windows Task Scheduler untuk menjalankan perintah `run 50` tiap 5 menit (setelah QA). Jangan membuat Task Scheduler sebelum memastikan database yang ditarget benar.

### Verifikasi database (baca-saja)

```sql
SELECT booking_code,status,payment_status,payment_expires_at
FROM bookings WHERE booking_code='NGG-20261206-0001';
SELECT b.booking_code,a.released_at FROM booking_allocations a
JOIN bookings b ON b.id=a.booking_id
WHERE b.booking_code='NGG-20261206-0001';
SELECT b.booking_code,e.event_type FROM booking_events e
JOIN bookings b ON b.id=e.booking_id
WHERE b.booking_code='NGG-20261206-0001' AND e.event_type='booking_expired';
```

Expected expired booking `cancelled/unpaid`, alokasi `released_at` terisi, event `booking_expired` satu kali. Katalog tanggal 10 Desember perlu dihitung ulang; jumlah akhir bergantung semua booking aktif dan perawatan. **Jangan anggap 8 unit pasti jika reservasi lain ada.**

### Rollback

Kembalikan `public/index.php` dari file `.bak-f7b616-*` untuk menonaktifkan sweep saat GET. Skrip CLI tidak mengubah kode lain. Perubahan database setelah `run` merupakan perubahan bisnis yang sah; rollback file tidak otomatis mengembalikan booking yang sudah dibatalkan.

### QA yang sudah dilakukan (pada sumber referensi, bukan XAMPP pengguna)

- Sintaks PHP kedua skrip: PASS.
- Pemasang `--check`, `--apply`, dan idempotensi pada salinan source referensi: PASS.
- Test koneksi database, expiry aktual, concurrency, HTTP 503, jumlah stok, dan Task Scheduler: **PENDING pengujian lokal**.
- Responsivitas/tema/keyboard: tidak ada halaman UI baru; uji regresi katalog dan checkout pada 390/1440 px tetap PENDING.

**Anti-Slop:** core referensi dipakai; tidak ada skill tambahan yang diasumsikan terpasang native. Delivery Gate keseluruhan tidak otomatis PASS.
