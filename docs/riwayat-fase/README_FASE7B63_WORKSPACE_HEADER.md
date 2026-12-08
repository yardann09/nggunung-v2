# Nggunung.id V2 — Fase 7B-6.3: Final Workspace Header Polish

## Design Read

- **Halaman:** header ruang kerja Staff dan Admin, termasuk sidebar drawer mobile.
- **Audiens:** petugas persewaan dan pengelola.
- **Arah visual:** Mountain Editorial; Forest Green & Cream; tipografi Lora + DM Sans; **ENERGY 2 / RHYTHM 2 / MOTION 1**.
- **Mode:** Anti-Slop DURING, pilihan sesi; hanya core referensi yang tersedia pada salinan proyek, tanpa mengklaim skill tambahan terpasang.

## Perubahan dan alasan

1. **Desktop (>1080 px):** navigasi workspace kini menyusun **logo di kiri** dan kelompok **Lihat katalog publik → toggle tema → dropdown akun di kanan**. Tautan publik ditampilkan sebagai tombol outline sekunder minimal tinggi 44 px, bukan lagi tautan sendirian di tengah navbar.
2. **Mobile/tablet (<=1080 px):** navbar tetap ringkas (logo, tema, akun); tautan **Lihat katalog publik** ditaruh dalam **Menu ruang kerja → Akses publik**. Sidebar tetap dapat dibuka dengan keyboard dan ditutup dengan Escape.
3. **Guest/User:** navigasi publik tidak berubah. Akses kerja Staff/Admin tetap melalui sidebar. Dropdown role tetap memiliki pintasan Dashboard dan logout POST+CSRF.
4. **CSS cache:** `phase7b6-workspace.css?v=7b6-3` untuk menghindari tampilan lama karena cache.

## Isi patch (hanya 5 file)

- `resources/views/layouts/public.php` — relokasi CTA publik dari tengah ke kanan.
- `resources/views/components/workspace-sidebar.php` — penambahan grup Akses publik pada drawer.
- `public/assets/css/phase7b6-workspace.css` — style tombol dan responsive visibility.
- `tests/phase7b63-workspace-header-contract.php` — uji non-database khusus Fase 7B-6.3.
- `tests/phase7b62-header-nav-contract.php` — adaptor kompatibilitas agar uji fase 6.2 yang tergantikan tidak mengharapkan UI lama.

Tidak mengubah controller, route, database, query dashboard, stok, CSRF, autentikasi, atau alur reservasi.

## Instalasi Windows XAMPP

1. **Backup** folder `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` atau tiga source file yang diganti.
2. Ekstrak ZIP patch ke folder sementara.
3. Salin folder `resources`, `public`, dan `tests` ke folder `NGGUNUNG_V2_FASE7B_PREVIEW` dengan **struktur direktori yang sama**. Pilih *Replace* hanya untuk file yang identik.
4. Jangan salin patch ke Nggunung.id V1 atau proyek HTTP Test aslinya; database tetap terpisah sesuai konfigurasi preview saat ini.
5. Di PowerShell pada root preview:

   ```powershell
   C:\xampp\php\php.exe -l .\resources\views\layouts\public.php
   C:\xampp\php\php.exe -l .\resources\views\components\workspace-sidebar.php
   C:\xampp\php\php.exe .\tests\phase7b63-workspace-header-contract.php
   C:\xampp\php\php.exe .\tests\phase7b6-workspace-unit.php
   C:\xampp\php\php.exe .\tests\account-menu-contract.php
   ```
6. Tekan `Ctrl+0` (zoom 100%) kemudian `Ctrl+Shift+R` di Firefox.
7. Buka dashboard Admin dan Staff:
   - `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=admin-dashboard`
   - `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=staff-dashboard`

## Pengujian yang dilaksanakan pada salinan sumber

| Pemeriksaan | Hasil |
|---|---|
| Sintaks PHP (layout, sidebar, test) | PASS |
| Parsing CSS menggunakan tinycss2 | 0 parser errors |
| Kontrak header fase 7B-6.3 | 20/20 PASS |
| Kontrak lama kompatibilitas | 20/20 PASS (delegasi ke 7B-6.3) |
| Kontrak workspace (non-DB) | 28/28 PASS |
| Kontrak dropdown akun (non-DB) | 9/9 PASS |
| Render offline Chromium: 2 role × 5 breakpoint (360,390,768,1024,1440) | 10/10 PASS; tanpa horizontal overflow atau error JS |
| Drawer mobile: Escape, inert saat ditutup, tautan publik terlihat dan menerima fokus | PASS di pratinjau offline |
| Toggle tema dark pada pratinjau | PASS secara fungsi |
| Pengujian Firefox/XAMPP pengguna + navigasi HTTP aktual | **PENDING** |
| Kontras kuantitatif, regresi booking/db end-to-end, Delivery Gate Anti-Slop penuh | **BELUM DIVERIFIKASI** |

**Batas QA:** Screenshot dihasilkan dari HTML hasil render PHP + CSS/JS lokal yang ditanam dalam pratinjau offline. Angka metrik QA bukan data database asli. Jangan menganggap screenshot sebagai bukti pengujian MySQL.

## Checklist manual untuk penerimaan

- Pada desktop 1440 px, tombol **Lihat katalog publik** berada di kanan, bersebelahan dengan tema dan akun pada Staff maupun Admin, tanpa tautan sendirian di tengah.
- Pada mobile 390/360 px, tidak ada CTA tambahan di navbar; buka `Menu ruang kerja`, scroll ke `Akses publik`, lalu tekan `Lihat katalog publik`.
- Kembali ke dashboard lewat dropdown akun; logout tetap berjalan dan tidak membocorkan route internal.
- Sidebar bisa dibuka/tutup dengan keyboard, Tab, Enter, Escape, dan klik area luar; fokus tetap terlihat.
- Coba light/dark pada layar 390 dan 1440 px; periksa juga 768/1024 dan zoom 200%.
- Pastikan tidak ada overflow atau elemen menumpuk saat dropdown akun terbuka.
- Validasi halaman memuat error/empty/success/disabled/loading dari modul lama tidak berubah; pengujian regresi operasional tetap diperlukan untuk penutupan Fase 7.

## Status

**Siap dipasang untuk QA Firefox/XAMPP. Belum CLOSED untuk Delivery Gate keseluruhan.**
