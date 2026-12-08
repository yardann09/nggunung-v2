# Fase 7B-6.11 — Unified Public Header & Theme Control

## Design Read
Public navigation for Guests, Users, Staff, and Admin visiting public pages; Refined Outdoor / Mountain Editorial. ENERGY 2 / RHYTHM 2 / MOTION 1.

## Perubahan
- Header publik light = cream, dark = forest pada semua route publik, termasuk Cek Booking/Panduan/Login/Register. Workspace Staff/Admin tidak diganti.
- Tombol Masuk Guest di header publik memakai outline. Pada Login/Register mobile, tombol header Masuk disembunyikan (form sudah menyediakan jalur yang relevan).
- Pada <=980px, tema dari header dipindahkan ke kontrol di drawer publik; pada desktop tetap di header.
- Drawer tetap berisi lima menu, preferensi tampilan, dan identitas. Light/dark disinkronkan lewat satu event handler `app.js` dan `localStorage` dengan key semula.
- Tidak mengubah backend, session, controller, CSRF, database, atau V1.

## Pemasangan
1. Backup salinan `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` (termasuk file lama `resources/views/layouts/public.php` dan `public/assets/js/app.js`).
2. Patch berurutan setelah Fase 7B-6.10. Ekstrak ZIP ini.
3. Salin `resources` dan `public` ke folder preview, pertahankan struktur; replace tiga file yang dicantumkan pada manifest.
4. Firefox Ctrl+0, Ctrl+Shift+R. Pastikan Apache/MySQL normal.
5. Jangan menyalin ke V1 atau `alat-camping-http-test`.

## QA manual di Firefox/XAMPP (PENDING)
- Pada Guest: Beranda, Katalog, Paket, Panduan, Cek Booking, Login, Register: light header cream, dark forest, tombol Masuk outline (disembunyikan pada Login/Register mobile), drawer terbuka dari kiri.
- Pada User, Staff, Admin: cek header publik tetap rapi dan menu akun bekerja; workspace tetap bertema existing.
- Cek 360, 390, 768, 1024, 1440 px; browser zoom 100%; tidak ada horizontal scroll.
- Mobile: buka drawer, toggle tema, tutup via X/Escape/backdrop, Tab tidak keluar drawer, fokus kembali ke Menu; reload dan navigasi route tetap mempertahankan tema.
- Desktop: tombol tema di header, tab aktif dan menu akun dapat dioperasikan mouse/keyboard.
- Lakukan uji halaman empty/error/loading/success/disabled terkait; tidak ada transaksi nyata dalam patch.

## Laporan gate
- Pemeriksaan yang benar-benar dijalankan dicatat dalam balasan penyerahan.
- Render browser dan pengujian koneksi database lokal belum dilakukan di mesin pengguna; status PENDING.
- Catatan keputusan visual: DESIGN.md terdahulu meletakkan tema di header publik; pemindahan *khusus mobile* ke drawer adalah keputusan terbaru yang disetujui pengguna, dan desktop mempertahankan kontrol header.
