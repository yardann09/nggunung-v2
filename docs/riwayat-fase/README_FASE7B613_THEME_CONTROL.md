# Nggunung.id V2 — Fase 7B-6.13: Homepage Theme Control

## Design Read
Halaman publik untuk pengunjung, penyewa, dan Staff/Admin yang sedang menjelajah. Visual language Refined Outdoor / Mountain Editorial; ENERGY 2 / RHYTHM 2 / MOTION 1. Satu kontrol tema di Beranda desktop dan drawer publik mobile; pilihan tema tetap global.

## Basis
Patch incremental di atas Fase 7B-6.12. Hanya source `resources/views/layouts/public.php` yang berubah. Tidak mengganti source lain, controller, route, database, CSS, maupun JS.

## Perubahan
- Desktop publik (lebih dari 980 px): kontrol tema hanya ada pada `page=home`, termasuk untuk role User, Staff, Admin yang membuka Beranda.
- Desktop halaman publik lainnya: tanpa kontrol tema, tetapi tetap memakai nilai `data-theme` dari `theme-init.js` dan key `nggunung-v2-theme` yang sama.
- Mobile (maksimal 980 px): kontrol tema tetap tersedia di drawer; tombol header memang tersembunyi oleh CSS Fase 7B-6.11.
- Pada workspace Staff/Admin (page group internal): tombol tema tetap tampil sebagaimana sebelumnya.
- Menu Masuk/Akun serta lima menu publik tetap utuh.

## Pemasangan Windows XAMPP
1. Backup `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\resources\views\layouts\public.php`.
2. Ekstrak ZIP dan salin `resources/views/layouts/public.php` ke folder preview yang sama.
3. Jangan gunakan patch ini jika file lokal sudah dimodifikasi setelah 7B-6.12 tanpa membandingkan diff; gabungkan tiga kondisi `if` pada tombol tema secara manual.
4. Firefox: `Ctrl+0`, lalu `Ctrl+Shift+R`.

## QA manual — belum dilakukan pada Firefox pengguna
- 1440 dan 1024 px: tombol tema ada hanya di Beranda publik, tidak di Katalog/Paket/Panduan/Cek Booking/Login/Register.
- 390 dan 360 px: tombol tema tidak muncul di navbar, tetapi tersedia di Menu > Tampilan; mampu dioperasikan dengan Tab/Enter/Escape.
- Pilih gelap dari Beranda, buka Panduan, pastikan gelap tetap aktif; kembali ke Beranda, tombol menawarkan Tema terang. Uji sebaliknya.
- Dengan role User/Admin/Staff, pindah dari Beranda publik ke Katalog; tema tetap bertahan. Pada workspace Staff/Admin toggle tema tetap ada.
- Cek light/dark, overflow, focus visible, serta keadaan drawer terbuka/tertutup; tidak ada status loading/empty/error baru karena patch hanya mengubah rendering kontrol.

## Pemeriksaan / Delivery Gate
PHP lint: dijalankan untuk file patch (lihat hasil laporan). Pemeriksaan struktur untuk 3 role branches dan penyimpanan tema: dijalankan. Pemeriksaan browser visual, user flow, dan Delivery Gate Anti-Slop penuh: **PENDING**, bukan PASS.
