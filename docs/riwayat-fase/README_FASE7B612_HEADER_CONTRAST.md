# Nggunung.id V2 — Fase 7B-6.12

## Tujuan
Perbaiki ikon gunung dan tagline pada Beranda yang hampir tidak terlihat di navbar cream, seragamkan warna navbar publik light/dark dan warna menu aktif. Pilihan tema tetap **global**, bukan dibatasi ke Beranda.

## Basis dan syarat
Patch incremental setelah Fase 7B-6.11 pada folder XAMPP `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`. Dibangun dari source referensi F7B611_QA_SITE. **Jangan pasang di V1 atau `alat-camping-http-test`.**

## File yang berubah
- `resources/views/layouts/public.php`: menambahkan 1 link CSS terakhir di `head`.
- `public/assets/css/phase7b612-header-contrast.css`: aturan terarah untuk header publik.

Tidak mengubah database, route, controller, session, CSRF, checkout, atau pengaturan tema JavaScript. Logo yang ada tetap dipakai.

## Pemasangan
1. Backup folder preview atau minimal dua file terkait (jangan mengubah database).
2. Ekstrak ZIP. Salin `resources` dan `public` ke folder preview dengan struktur yang sama.
3. Pastikan di source HTML halaman ada `phase7b612-header-contrast.css?v=7b612-1` tepat sebelum `</head>`.
4. Buka Firefox `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`, atur zoom **100%** lalu `Ctrl+Shift+R`.
5. Jika ternyata file layout lokal sudah diedit setelah Fase 7B-6.11, **jangan overwrite** layout: cukup tambahkan link CSS di atas tepat sebelum `</head>` dan salin file CSS-nya.

## QA manual
- 360, 390, 768, 1024, 1440px; tema light/dark.
- Beranda: ikon gunung, nama, tagline terbaca di navbar cream (light), dan tetap terbaca pada dark.
- Panduan, Katalog, Cek Booking, Login, Register: header light seragam dan tombol Masuk tetap outline.
- Cek active tab tiap halaman (hijau Moss pada light, hijau gelap pada dark).
- Mobile drawer masih dapat dibuka, ditutup lewat X, overlay, Escape, kontrol tema berada dalam drawer, fokus keyboard tetap benar.
- Perpindahan halaman tidak mengubah pilihan tema tanpa aksi pengguna.
- Staff/Admin workspace tetap hijau; akses role dan booking tetap berfungsi.
- Cek tidak ada horizontal overflow dan focus ring tetap terlihat.

## Status pemeriksaan
- PHP lint: PASS.
- CSS parser: PASS.
- Keberadaan file dan linkage CSS: PASS.
- QA browser nyata dan alur sistem: **PENDING**, tidak diuji di Firefox/XAMPP pengguna.
- Delivery Gate Anti-Slop keseluruhan: **PENDING**.
