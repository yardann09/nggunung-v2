# Nggunung.id V2 — Fase 7B-6.14: audit transaksi dan insiden kehilangan

## Design Read
Jenis: halaman operasional pengembalian Staff dan pengelolaan perawatan; audiens: Staff/Admin. Bahasa visual Forest Green + Cream; ENERGY 2 / RHYTHM 2 / MOTION 1. UI yang ada dipertahankan.

## Hasil audit berbasis source
- Sudah ada: pembayaran dummy (`PaymentController`), serah-terima, pengembalian sekali proses, kerusakan per alokasi, stok `maintenance_units`, formulir perawatan, dan `replacement_cases`.
- Belum ada sebelum patch: pemisahan **unit hilang** dari **unit rusak**, dan gerbang agar item hilang tak dapat dinyatakan layak tanpa pengganti.
- Catatan: source memakai model penggantian fisik administratif, bukan invoice/tagihan atau refund uang nyata.

## Sebelum memasang
1. BACKUP folder `NGGUNUNG_V2_FASE7B_PREVIEW` dan export database yang benar-benar dipakai.
2. Pastikan patch 7B-6.13 sudah terpasang (patch ini tidak mengubah navbar).
3. Periksa database yang dipilih di phpMyAdmin. `SELECT DATABASE();` dan daftar constraint `booking_return_items`.
4. Jika skema tabel berbeda, **jangan jalankan migrasi**. Kirim struktur tabel untuk rekonsiliasi.
5. Jalankan `database/migrations/007_phase7b614_damage_loss.sql` **sekali saja** pada DB V2 setelah backup. Migration ALTER TABLE bukan idempoten.
6. Salin *hanya* 6 berkas app/resources dari ZIP ke struktur folder proyek preview. Jangan salin SQL sebagai PHP.

## Perubahan
- Form pengembalian mempunyai jumlah `rusak` dan `hilang` per alokasi.
- Server memvalidasi `rusak + hilang <= dialokasikan`; catatan wajib untuk kasus insiden.
- `returned_units` berisi unit fisik yang benar-benar diterima (= allocated - missing).
- Unit rusak + hilang masuk stok diblokir (`maintenance_units`) dalam transaksi yang sama.
- Satu catatan perawatan menyimpan `missing_units` terpisah; tidak bisa ditutup jika penggantian kehilangan belum berstatus `received`.
- Pencatatan penggantian tetap administratif, bukan pembayaran nyata.

## Perhatian: batas cakupan
- Tidak ada pengujian end-to-end MySQL atau Firefox pada komputer pengguna.
- Penggantian rusak masih membutuhkan keputusan operasional Admin/Staff pada alur yang tersedia, belum merupakan klaim otomatis ke penyewa.
- Untuk menunjukkan kewajiban langsung kepada User, diperlukan penambahan halaman status insiden pada riwayat booking dengan kontrol akses per pemilik. Itu **belum termasuk patch ini**.
- `replacement_cases` berasal dari migration 005, bukan `maintenance_replacement_requests` pada migration 002 yang tidak digunakan model aktif. Jangan menggabungkan kedua tabel tanpa rekonsiliasi.

## Skenario QA
1. Booking ongoing qty=2: hilang=1 rusak=0 → returned=1, blocked=1, booking completed.
2. Booking ongoing qty=1: hilang=1 → returned=0; catatan wajib; stok blocked=1.
3. rusak=1, hilang=1 dengan qty=1 → 422, tidak tersimpan.
4. Hilang pada komponen paket fisik → valid; hilang pada kapasitas paket abstrak → ditolak.
5. Selesaikan perawatan unit hilang sebelum replacement `received` → ditolak.
6. Catat penggantian lalu `received`, verifikasi fisik, tutup perawatan → blocked turun, stok tersedia kembali.
7. Booking completed dipost ulang → tidak menggandakan record.
8. Guest/User mengakses aksi Staff → harus 403 atau dialihkan login; token CSRF salah → harus ditolak.
9. Buka di 360,390,768,1024,1440; light/dark; fokus Tab/Enter; empty/error/success/disabled.
10. Pastikan stok rentang tanggal dan booking simultan tidak oversell.

Status: KODE DAN MIGRASI DISIAPKAN; belum diterapkan ke database lokal pengguna.
