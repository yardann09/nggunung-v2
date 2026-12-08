# Nggunung.id V2 — Fase 7B-6.2: Penyederhanaan navbar Staff/Admin

## Tujuan

Menghilangkan duplikasi navigasi di ruang kerja internal. Sidebar tetap menjadi navigasi utama. Dropdown akun tetap menjadi pintasan ke Dashboard Staff/Admin. Navbar desktop hanya menyisakan **Lihat katalog publik** di tengah, diikuti tombol tema dan dropdown akun di kanan. Navbar Guest/User tidak berubah.

## Basis dan batas patch

Patch dibuat dari salinan Fase 7B-6.1 setelah perbaikan tombol kembali. Mengubah hanya `resources/views/layouts/public.php`, ditambah skrip pengujian non-database baru di `tests/phase7b62-header-nav-contract.php`. Tidak ada perubahan pada CSS, JS, controller, route, stok, CSRF, maupun database.

## Instalasi (Windows XAMPP)

1. **Backup** `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\resources\views\layouts\public.php`.
2. Ekstrak ZIP ke folder sementara.
3. Salin `resources\views\layouts\public.php` ke path yang sama di folder preview, pilih Replace.
4. Opsional, salin `tests\phase7b62-header-nav-contract.php` ke folder tests preview.
5. Di VS Code PowerShell dari root preview, jalankan:
   ```powershell
   C:\xampp\php\php.exe -l .\resources\views\layouts\public.php
   C:\xampp\php\php.exe .\tests\phase7b62-header-nav-contract.php
   ```
6. Di Firefox, tekan `Ctrl+0` untuk zoom 100% dan `Ctrl+Shift+R` untuk refresh.
7. Buka dashboard akun Admin dan Staff lalu cek navbar atas dan dropdown.

## Hasil yang diharapkan

- **Desktop Staff/Admin:** navigasi tengah hanya `Lihat katalog publik`; menu kerja tersedia di sidebar, sehingga tidak ada `Ringkasan Staff/Admin` atau `Booking` ganda di navbar atas.
- **Mobile ≤1080 px:** navbar tengah tetap tersembunyi sesuai CSS yang ada, buka sidebar melalui `Menu ruang kerja`.
- **Dropdown akun:** akses `Dashboard Admin` atau `Dashboard Staff` dan logout POST+CSRF tetap ada.
- **Guest/User:** navigasi publik tetap seperti sebelumnya.

## Pengujian yang telah dijalankan pada salinan proyek

- PHP syntax: PASS.
- `phase7b62-header-nav-contract.php`: 14/14 PASS.
- `account-menu-contract.php`: 9/9 PASS.
- `phase7b6-workspace-unit.php`: 28/28 PASS.

**Belum diuji**: tampilan langsung di Firefox/XAMPP pengguna; interaksi tombol pada server HTTP; penilaian light/dark pada perangkat aktual; seluruh Delivery Gate Anti-Slop. Tidak ada basis untuk mengklaim semuanya PASS.

## Checklist uji manual

- Desktop Admin 1440 dan Staff 1440: navbar tidak duplikatif, tautan katalog bekerja, dropdown kembali dashboard bekerja.
- Mobile 390 dan tablet 768: tombol `Menu ruang kerja`, Escape, klik area luar, dan fokus keyboard berfungsi.
- Tema light dan dark tetap terbaca dan state aktif sidebar tepat.
- Periksa bahwa menu `Booking & serah-terima` pada sidebar masih mengarah ke halaman operasional.

**Jangan pasang pada Nggunung.id V1** atau salinan yang belum memasang patch Fase 7B-6.1. Tidak perlu menjalankan migrasi atau menyalin data produk.
