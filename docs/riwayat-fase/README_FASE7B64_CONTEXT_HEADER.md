# Nggunung.id V2 — Fase 7B-6.4 Context-Aware Navbar

## Design Read
Jenis: header publik dan ruang kerja internal. Audiens: Guest, User, Staff, Admin. Visual language: Refined Outdoor / Mountain Editorial, Forest Green & Cream, Lora + DM Sans. ENERGY 2 / RHYTHM 2 / MOTION 1. Anti-Slop DURING adalah pilihan sesi; core project digunakan, tanpa mengklaim skill tambahan terpasang native.

## Perubahan yang dilakukan
- **Workspace Admin/Staff desktop**: tombol outline `Lihat katalog publik` tetap berada di kelompok kontrol kanan, sebelum tombol tema dan dropdown akun.
- **Halaman publik dengan role Admin/Staff**: tombol `Lihat katalog publik` disembunyikan (sebab nav publik sudah memiliki `Sewa Perlengkapan`). Dropdown akun tetap menawarkan `Dashboard Admin` atau `Dashboard Staff` dan logout.
- **Halaman publik semua role**: lima tautan menu tetap ada dan berfungsi, diposisikan secara terpusat pada desktop; penanda aktif berupa background halus. Ini tab berbentuk link (`<a>`), bukan tombol submit.
- **Mobile**: mempertahankan menu publik existing dan `Menu ruang kerja` + sidebar pada workspace. Akses katalog publik di workspace mobile tetap berasal dari patch 7B-6.3.
- **Tidak ada perubahan** pada hak akses, controller, database, booking, atau metadata transaksi.

## Prasyarat dan pemasangan
Patch delta ini ditujukan untuk proyek `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` yang sudah memperoleh Fase 7B-6.3. Jangan salin ke V1 atau `alat-camping-http-test`.

1. Backup folder preview, atau setidaknya `resources/views/layouts/public.php` dan folder CSS.
2. Ekstrak ZIP ke folder sementara, salin folder `resources`, `public`, dan `tests` ke folder preview sambil mempertahankan struktur; pilih Replace pada file yang sama.
3. Tidak perlu menjalankan migration/SQL. Periksa database tetap `nggunung_v2_http_test`.
4. Buka Firefox dengan zoom 100% (Ctrl+0), kemudian hard-refresh (Ctrl+Shift+R).

## Pemeriksaan otomatis yang benar-benar dijalankan di lingkungan penyerahan
- `php -l resources/views/layouts/public.php`: PASS.
- `php tests/phase7b64-context-header-contract.php`: 20/20 PASS.
- `php tests/phase7b63-workspace-header-contract.php`: 20/20 PASS (cachebuster diadaptasi).
- `php tests/phase7b62-header-nav-contract.php`: 20/20 PASS (wrapper kontrak terbaru).
- `php tests/phase7b6-workspace-unit.php`: 28/28 PASS.
- `php tests/account-menu-contract.php`: 9/9 PASS.
- CSS parsing via tinycss2: tidak ada top-level syntax errors.

**PENDING:** render otomatis browser (sandbox Chromium menolak akses halaman lokal), Firefox/XAMPP milik pengguna, dan Delivery Gate Anti-Slop seluruh sistem. Jangan menandai PASS tanpa pengujian.

## Manual QA di Firefox (centang PASS/FAIL untuk masing-masing)
- Desktop 1440 dan 1024 px: pada Dashboard Staff/Admin terlihat satu tombol outline katalog di kanan dekat tema dan akun, tanpa menu Ringkasan/Booking di navbar atas.
- Desktop 1440 dan 1024 px: ketika Staff/Admin membuka Katalog, Beranda, Panduan, tidak muncul CTA katalog ekstra; lima menu publik berada di tengah dengan active tab halus.
- Desktop 1440 dan 1024 px: Guest/User masih melihat menu publik yang benar dan tidak ada konten bertabrakan.
- Mobile 360 dan 390 px: logo, tema, akun/menu tidak bertabrakan; di workspace, katalog ada dalam `Menu ruang kerja`; pada publik, menu utama bekerja.
- 768 px dan kedua tema: cek pembungkusan header dan tidak ada horizontal overflow.
- Keyboard: Tab, Enter, Escape pada tab/menu, dropdown akun, dan drawer sidebar; fokus tampak. Lanjutkan uji toggle tema setelah reload.
- Loading/empty/error/success/disabled: patch ini tidak mengubah state transaksi atau booking. Periksa bahwa komponen terkait tetap sama setelah navigasi, termasuk empty state Antrean Pembatalan.
- Operasional: uji klik katalog, kembali Dashboard via dropdown, logout, serta proteksi role. Jangan gunakan pengujian ini untuk mengklaim end-to-end checkout sudah diuji ulang.

## Jika ada masalah
Rollback file `public.php` dan CSS dari backup. CSS baru dapat dihapus jika referensinya di `public.php` ikut dirollback. Jangan rollback database.
