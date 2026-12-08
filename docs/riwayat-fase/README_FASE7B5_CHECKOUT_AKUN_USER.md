# Nggunung.id V2: Fase 7B-5 (Checkout dan Akun User)

**Tanggal:** 6 Desember 2026  
**Mode:** Anti-Slop DURING (session override untuk percakapan ini)  
**Status penyerahan:** patch implementasi salinan preview, siap dipasang dan diverifikasi di XAMPP; **bukan** release produksi dan **bukan** pernyataan lulus Delivery Gate penuh.

## Design Read

Reading this as: checkout, status reservasi, riwayat, detail booking, pembatalan, cek booking, dan profil untuk Guest/User, dengan visual language Mountain Editorial / Outdoor Editorial (Refined Outdoor), ENERGY 2, RHYTHM 2, MOTION 1. Tujuan: menyelesaikan alur sewa dengan informasi jelas, data dari backend, dan langkah yang dapat ditindaklanjuti. Mengikuti Forest Green/Cream dan font Lora + DM Sans dari keputusan sebelumnya. Tidak memakai gambar stok/testimoni/rating buatan.

## Apa yang diperbarui

- Checkout: ringkasan tanggal dan biaya, form kontak, stok terverifikasi, pesan gagal, CSRF dan pencegahan submit ganda.
- Hasil booking / receipt: kode booking, tenggat pembayaran awal (WIB), status dari database, dan tombol simulasi hanya untuk pending/unpaid.
- Riwayat: filter status via query database dengan whitelist, count dan pagination sesuai filter; empty state dan detail tindakan per status.
- Profil: tampilan akun read-only yang jujur, navigasi ke riwayat dan katalog.
- Cek booking, hasil verifikasi, permohonan pembatalan, riwayat pembatalan, kartu pengambilan: tampilan diselaraskan, akses backend tetap terlindungi.
- Header penyewa: avatar huruf, dropdown native, logout POST+CSRF, tombol tema, dan menu mobile.
- Tidak ada perubahan skema database, penanganan booking concurrency, stok, pembayaran, atau masa kedaluwarsa.

## Isi patch

```
app/Controllers/BookingHistoryController.php
app/Models/BookingReader.php
resources/views/components/user-nav.php
resources/views/layouts/public.php
resources/views/public/checkout.php
resources/views/public/booking-receipt.php
resources/views/public/booking-lookup.php
resources/views/public/booking-status.php
resources/views/public/pickup-card.php
resources/views/user/account.php
resources/views/user/booking-history.php
resources/views/user/cancellation-form.php
resources/views/user/cancellation-history.php
public/assets/css/phase7b5-user.css
public/assets/js/phase7b5-user.js
tests/phase7b5-unit.php
```

## Pemasangan di Windows XAMPP

1. **Backup** folder `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` terlebih dahulu.
2. Pastikan yang aktif adalah salinan `NGGUNUNG_V2_FASE7B_PREVIEW`, **bukan** `alat-camping` atau `alat-camping-http-test` asli. Jangan menimpa V1.
3. Ekstrak `FASE7B5_PATCH_CHECKOUT_AKUN_USER.zip` ke folder sementara.
4. Salin folder `app`, `resources`, `public`, dan `tests` dari folder sementara ke root preview, lalu pilih **Replace** untuk file dengan nama sama.
5. Jalankan Apache dan MySQL. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`, pakai zoom **100%** (`Ctrl+0`), dan muat ulang paksa (`Ctrl+Shift+R`).
6. Gunakan database test **`nggunung_v2_http_test`**. JANGAN mengubah konfigurasi agar tersambung ke database utama.

## URL penting

- Katalog: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`
- Login: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=login`
- Riwayat (login User): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=riwayat-sewa`
- Profil (login User): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=profil`
- Pembatalan (login User): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=pembatalan-saya`
- Cek booking: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=cek-booking`
- Checkout hanya dibuka setelah memilih **produk nyata yang ada di database uji**, rentang tanggal valid, jumlah, dan login sebagai User. Jangan menebak product_id/booking_id.

## Checklist QA untuk Firefox/XAMPP

- [ ] CH-01: User login dari checkout kembali ke checkout yang sama.
- [ ] CH-02: Form kontak kosong/tidak valid menampilkan validasi dan tidak membuat booking.
- [ ] CH-03: Jika stok uji 0, submit checkout disabled dan ada instruksi memperbaiki rencana sewa.
- [ ] CH-04: Jika stok test tersedia, satu klik membuat tepat satu booking; cek status pending/unpaid, stok ditahan dan tenggat 30 menit di DB.
- [ ] CH-05: Kode booking dan status sesuai database, tombol pembayaran simulasi hanya pada pending/unpaid.
- [ ] CH-06: Klik simulasi pembayaran (hanya di DB test) memeriksa tenggat dan mengubah status sesuai aturan asli.
- [ ] CH-07: Riwayat menampilkan data User yang login saja; filter status dan pagination bekerja lintas semua halaman.
- [ ] CH-08: Detail booking milik akun lain ditolak (404/403 sebagaimana kebijakan aplikasi).
- [ ] CH-09: Pembatalan User memerlukan alasan dan centang persetujuan, bukan langsung melepas stok.
- [ ] CH-10: Cek booking memerlukan kode dan kontak cocok; tidak membocorkan kontak pada hasil.
- [ ] CH-11: Tampilkan loading, error, empty, success, dan disabled state sesuai kondisi yang tersedia.
- [ ] CH-12: Periksa 360, 390, 768, 1024, 1440 px; zoom 100%; light/dark; fokus keyboard; menu/dropdown Escape.

Jika database test masih kosong, pengujian visual kosong tetap valid; pengujian end-to-end membutuhkan inventaris simulasi **hanya di DB test** dengan backup dan tanpa produk fiktif pada database utama.

## Hasil yang benar-benar dijalankan di lingkungan asisten

- PHP lint semua file yang dimodifikasi: PASS.
- `php tests/phase7b5-unit.php`: **20/20 PASS** (kontrak source; tanpa MySQL).
- Chromium offline dari HTML hasil render PHP menggunakan fixture yang disimpan **di luar patch**: **16 keadaan x 5 lebar = 80/80 PASS** untuk horizontal overflow dan error JS.
- Pemeriksaan interaksi offline: **20/20 PASS** (menu, Escape, dropdown, tema, form CSRF, stok disabled, status payment, history, form pembatalan).
- Regresi lama: `phase4a-unit` 17/17, `phase4c-unit` 37/37, `phase5b-unit` 36/36, `account-menu-contract` 9/9, `auth-unit` 11/11, `dashboard-redesign-contract` 15/15 PASS.
- `phase4b-unit` **18/20** pada salinan ini: 2 uji *lama* bergantung pada `tools/expire-unpaid-phase4b.php` yang memang tidak disertakan dalam source ZIP audit. **Tidak menunjukkan kegagalan logika checkout**, tetapi pemeriksaan CLI tidak dapat diverifikasi dari paket ini. Tidak mengarang hasil PASS.
- Belum diuji: koneksi MySQL nyata dan browser Firefox/XAMPP milik pengguna, booking concurrency/end-to-end setelah patch, serta audit Delivery Gate Anti-Slop secara menyeluruh.

## Laporan Anti-Slop DURING (terbatas)

- **R-23 PASS untuk patch ini**: hanya menggunakan ilustrasi suasana pegunungan yang telah disetujui dan berlabel; tidak mengarang foto inventaris, rating, stok, testimoni, atau statistik.
- **R-24 PASS pada navigasi yang diubah**: tautan ke route yang terdaftar; User logout tetap POST+CSRF.
- **R-26 PASS pada kontrol yang diuji offline**: tombol submit, menu, tema, filter status, dan disclosure memiliki aksi nyata.
- **R-27 PASS pada kondisi yang tersedia di preview**: empty, error, success, disabled, loading pada komponen yang terkait.
- **R-32 PASS pada kontrol teruji offline**: keyboard, Tab/focus dan Escape pada navigasi/menu.
- **R-34 PASS pada pratinjau offline**: light/dark pada 5 ukuran layar.
- **R-35 PENDING**: pengujian browser XAMPP dan MySQL sesungguhnya belum dijalankan; tidak mengklaim Delivery Gate final PASS.
- **R-25 PENDING untuk audit WCAG otomatis menyeluruh**: styling menggunakan token kontras, tetapi audit kontras komprehensif belum dijalankan di Firefox.
- **R-40 PENDING untuk audit performa penuh**: gambar baru yang dipakai memiliki dimensi dan menggunakan `loading="lazy"` pada gambar sekunder; pengukuran performa belum dijalankan.

Tidak ada klaim rilis produksi. Fase 7B-5 dapat dinyatakan selesai sebagai **implementasi + QA offline**, tetapi status penerimaan pengguna (UAT) dan release hardening menunggu hasil test XAMPP.

## Status proyek setelah fase ini

Beranda, Katalog, Detail Produk/Paket, dan Checkout/Akun User telah memiliki implementasi redesign pada salinan preview. **Dashboard Staff dan Admin belum direfaktor pada fase ini**, dan belum boleh dianggap selesai hanya karena screenshot/QA User telah lulus.
