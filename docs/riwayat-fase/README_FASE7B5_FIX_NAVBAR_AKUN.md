# Nggunung.id V2 — Fase 7B-5.1: Perbaikan Navbar Akun Login

## Design Read
- Jenis: header bersama pada Beranda, Checkout, dan halaman akun.
- Audiens: Guest, User, Staff, Admin (perbaikan utama: User login di Beranda).
- Visual language: Mountain Editorial; Forest Green & Cream; Lora + DM Sans.
- Dials: ENERGY 2 / RHYTHM 2 / MOTION 1.

## Temuan pada screenshot pengguna
- Tombol `Tema gelap` dan dropdown `Uji 6B User` tampak saling bertumpuk.
- Checkout desktop terlihat terstruktur baik; screenshot mobile sedang digulir dan belum memperlihatkan navbar.

## Akar masalah yang dikonfirmasi dari kode
1. `account-menu.css` membuat `.workspace-theme-toggle` menjadi ikon 44 × 44 px dengan `font-size: 0`.
2. CSS Beranda `phase7b-mountain-home.css` dimuat **setelahnya** dan menerapkan `.is-home .theme-toggle { font-size: .82rem; }` dan pseudo-icon sendiri, sehingga teks tombol muncul di kotak ikon dan menimpa kontrol akun.
3. `account-menu.js` hanya mencari `#workspace-account` untuk Staff/Admin, bukan `#f7u-user-account` milik User.
4. Saat popup dibuka di layar 360 px, popover sebelumnya menonjol keluar ke kiri.

## Patch: tepat tiga file
- `public/assets/css/phase7b5-header-controls.css` (baru): penataan ikon, account trigger dan popup pada Beranda; tidak mengubah gambar, form, atau sistem booking.
- `public/assets/js/account-menu.js` (revisi): menutup menu akun User dan Staff/Admin lewat Escape, klik di luar, perpindahan fokus, serta toggle menu mobile.
- `resources/views/layouts/public.php` (revisi): menambahkan stylesheet paling akhir dan mengganti query versi JS agar cache lama tidak dipakai.

## Cara pemasangan pada SALINAN PREVIEW
1. Backup file lama `resources/views/layouts/public.php` dan `public/assets/js/account-menu.js`.
2. Ekstrak ZIP patch ini ke folder sementara.
3. Salin `resources/` dan `public/` dari patch ke `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\` (pertahankan struktur direktori; hanya file yang sama yang di-Replace).
4. Jalankan Apache, buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda` dan login sebagai **User pengujian**.
5. Tekan `Ctrl + 0` untuk zoom 100%, lalu `Ctrl + Shift + R` untuk hard refresh.
6. Uji tombol tema dan popup akun pada Beranda serta Checkout, pada mode light dan dark.

**Jangan pasang pada Nggunung.id V1 atau folder HTTP Test asli.** Patch ini tidak menyentuh database maupun controller booking.

## Pengujian yang benar-benar dilakukan di lingkungan pembuat patch
- `php -l` untuk layout: PASS.
- Render HTML terisolasi berbasis header dan CSS proyek: 360, 390, 768, 1024, 1440, 1920 px — tombol tema dan akun tidak bertabrakan: PASS.
- Pada 360, 390, 768, 1024, 1440 px: pergantian tema dan ikon, popup terlihat seluruhnya, dapat dibuka, dan Escape menutupnya: PASS.
- Tidak ada horizontal overflow di rentang itu: PASS.
- Guest, backend PHP + MySQL XAMPP asli, seluruh halaman Staff/Admin setelah patch: BELUM diverifikasi dalam browser lokal pengguna.
- Delivery Gate Anti-Slop lengkap, regresi booking, keadaan sukses/error/empty semua halaman: BELUM dijalankan; perubahan ini khusus header.

## Checklist penerimaan pengguna
- [ ] N-01 — User login, Beranda desktop 1440 px, tombol tema 44 px dan menu akun tidak tumpang tindih.
- [ ] N-02 — User login, mobile 360/390 px, logo, tema, akun, Menu tidak bertabrakan.
- [ ] N-03 — Dropdown User terbuka, Escape dan klik di luar menutup popup.
- [ ] N-04 — Light/dark, ikon tema dan nama menu sesuai, tidak ada teks keluar dari tombol.
- [ ] N-05 — Checkout desktop/mobile tetap rapi; navigasi dan kontak reservasi tetap bekerja.
- [ ] N-06 — Saat Guest, tombol tema dan Masuk tetap normal.
- [ ] N-07 — Login Staff dan Admin: menu akun dan logout tetap dapat digunakan.

**Status:** patch siap untuk uji manual XAMPP; belum dinyatakan CLOSED.
