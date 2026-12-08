# Fase 7B-6.8 — Redesign Login & Daftar Akun

## Basis dan pemasangan
Patch incremental, untuk **NGGUNUNG_V2_FASE7B_PREVIEW** setelah Fase 7B-6.7. **Backup** folder preview sebelum menyalin `resources/` dan `public/` dari ZIP, lalu refresh browser (`Ctrl+Shift+R`). Jangan memasang ke proyek V1 atau database. Tidak perlu menjalankan SQL.

## Design Read
Halaman: Login/Daftar penyewa. Audiens: Guest dan penyewa kembali. Visual: Refined Outdoor / Mountain Editorial, Lora + DM Sans, Forest Green/Cream, ENERGY 2 / RHYTHM 2 / MOTION 1. Desktop memakai ilustrasi editorial pegunungan+tenda yang diberi label jelas, mobile fokus pada form. Ilustrasi orisinal SVG bukan foto inventaris.

## Cakupan file
- `resources/views/auth/login.php` — panel ilustrasi dan tombol kembali; input, CSRF, next, error tetap
- `resources/views/auth/register.php` — visual dan tombol kembali; field, validasi, CSRF tetap
- `resources/views/layouts/public.php` — satu stylesheet auth terpisah pada halaman auth, membawa patch navigasi 7B-6.7
- `public/assets/css/phase7b68-auth.css` — styling auth scoped dan responsif
- `public/assets/images/auth-mountain-editorial.svg` — ilustrasi alam original (bukan foto barang)

## Keadaan dan pemeriksaan
- Initial/empty: field form kosong, CTA aktif sesuai validasi.
- Loading: tombol `Memproses…` disabled oleh JS auth yang sudah ada.
- Error: login pesan generik, registrasi ringkasan + field error; tetap dari server.
- Success: flash session dipertahankan; redirect role/next tetap dari controller.
- Keyboard: tombol kembali, field, tampilkan sandi dan submit dapat ditab; Enter dan focus-visible.
- Tema: warna utama dari token CSS, periksa light dan dark.
- Breakpoint yang harus diuji di Firefox XAMPP: 360, 390, 768, 1024, 1440 px dan zoom 100%/200%.
- Uji regresi server: login User/Staff/Admin dan redirect, register unik, CSRF 419, logout, proteksi route, header/drawer publik.

## Status QA
PHP lint dan tes statis: dijalankan ketika penyusunan patch. Render browser XAMPP lokal dan verifikasi database: **BELUM DIUJI**. Delivery Gate Anti-Slop keseluruhan tetap **PENDING**.
