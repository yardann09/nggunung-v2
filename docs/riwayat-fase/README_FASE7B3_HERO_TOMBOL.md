# Nggunung.id V2, Fase 7B-3: Sinkronisasi Hero + CTA Beranda

**Status:** Patch siap diuji di preview terpisah, belum diterapkan ke XAMPP pengguna atau dianggap layak rilis publik.
**Mode Anti-Slop:** DURING (session override). Core `antislop.md` digunakan sebagai referensi; skill tambahan tidak diklaim aktif tanpa berkas yang tersedia dan satu versi.

## Design Read

Reading this as: Beranda publik untuk Guest dan User yang akan menyewa perlengkapan camping, dalam visual Mountain Editorial / Refined Outdoor, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

## Perubahan yang sengaja dibatasi

1. `resources/views/public/home.php`: mengganti aset `<picture>` dengan nama versi baru, mempertahankan foto sebagai ilustrasi suasana, dan menyamakan CTA penting menjadi tombol yang tetap berupa tautan `<a>`.
2. `resources/views/layouts/public.php`: menaikkan parameter versi CSS ke `?v=7b3` untuk mencegah cache tampilan lama.
3. `public/assets/css/phase7b-mountain-home.css`: mempertahankan seluruh elemen HTML/layout; memperbaiki fokus gambar desktop agar puncak gunung terlihat di bawah navbar, menyelaraskan overlay foto mobile dan menambahkan sistem button `.f7-action-btn`.
4. `public/assets/images/hero-pendaki-desktop-f7b3.webp`: gambar pendaki desktop bernama baru (mencegah cache gambar tenda sebelumnya).
5. `public/assets/images/hero-pendaki-mobile-f7b3.webp`: gambar portrait untuk mobile, sosok pendaki di kanan bawah.

Tidak mengubah Controller, Model, Services, SQL, database, alokasi stok, login, CSRF, ataupun kode reservasi. Tidak mengklaim ilustrasi itu foto pelanggan, inventaris, atau lokasi nyata.

## Langkah pemasangan aman

1. **Jangan mengedit** folder `alat-camping`, `alat-camping-http-test`, database utama, atau V1.
2. Buka `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` yang sebelumnya berjalan.
3. Backup 3 file PHP/CSS yang akan diganti di folder preview: `resources\views\public\home.php`, `resources\views\layouts\public.php`, dan `public\assets\css\phase7b-mountain-home.css`.
4. Ekstrak ZIP patch dan **salin struktur `resources/` dan `public/` ke dalam folder preview**, menyetujui replace hanya pada file yang tercantum di atas. Kedua gambar baru akan ditambahkan tanpa menghapus aset lama.
5. Pastikan file gambar ada:
   - `public\assets\images\hero-pendaki-desktop-f7b3.webp`
   - `public\assets\images\hero-pendaki-mobile-f7b3.webp`
6. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`.
7. Tekan `Ctrl + 0` untuk zoom 100%; lalu `Ctrl + Shift + R` untuk paksa muat ulang.
8. Jika masih melihat tenda desktop: periksa View Source halaman: harus merujuk `hero-pendaki-desktop-f7b3.webp`. Coba akses aset langsung di `.../public/assets/images/hero-pendaki-desktop-f7b3.webp`. Jika 404, perbaiki lokasi penyalinan, jangan mengubah database.

## Verifikasi untuk Firefox/XAMPP (belum dijalankan oleh pembuat patch)

- Desktop 1440 px: foto pendaki terlihat jelas di kanan, puncak gunung terbaca, navbar tidak menyembunyikan fokus gunung; konten terpusat <=1280 px.
- Mobile 360 dan 390 px: pendaki tetap rendah di sisi kanan, teks dan tombol tetap terbaca, tidak ada horizontal overflow atau header yang bertumpuk.
- Tablet 768/1024: `Menu` dapat dibuka dengan keyboard Enter/Space dan ditutup dengan Escape.
- Klik `Rencanakan Sewamu`: fokus pindah ke tanggal mulai; validasi tanggal 1-30 hari dan disabled submit saat rentang tidak valid tetap berfungsi.
- Pastikan CTA `Lihat semua perlengkapan`, `Lihat paket camping`, `Baca aturan sewa`, `Baca artikel dan panduan` membuka route yang benar.
- Uji light/dark setelah reload, focus-visible, loading, empty/error katalog, tombol disabled, dan navigasi back.
- Uji ulang login, checkout, anti-CSRF, stok, pembatalan hanya setelah perubahan antarmuka dinyatakan aman pada environment lokal.

## Bukti uji yang benar-benar dijalankan di lingkungan pembuat patch

- PHP lint: PASS untuk 2 file PHP yang berubah.
- HTTP 200 dari PHP server lokal untuk Beranda dan 2 aset hero.
- Screenshot Chromium *offline HTML* dari output PHP: 360, 390, 768, 1024, 1440, 1920 px, tidak ada overflow horizontal dan tidak ada error JavaScript.
- `<picture>` responsif: browser memilih aset mobile pada 360/390 dan desktop pada 768/1024/1440/1920.
- Focus tombol Rencanakan Sewamu, menu Escape, light/dark, validasi tanggal: PASS pada pratinjau offline.
- Browser langsung ke HTTP localhost: diblokir oleh runtime pembuat patch; **bukan uji browser XAMPP pengguna**.
- MySQL asli, stok booking dan data inventaris: tidak terhubung pada runtime pembuat patch.

## Rollback

Kembalikan ketiga file lama yang dibackup. Gambar baru yang tidak dirujuk boleh dibiarkan. Database tidak perlu di-rollback karena patch tidak membuat perubahan data.

## Status Anti-Slop / Delivery Gate

- Hard Gate: **belum lulus menyeluruh** karena tidak ada click-through dari semua role dan semua state.
- Purpose-Gate: **terdokumentasi**; foto memperjelas identitas outdoor, overlay menjaga kontras, CTA sebagai tombol untuk aksi utama, container 1280 px menjaga ritme baca.
- Liveliness: **direncanakan** ENERGY 2/RHYTHM 2/MOTION 1; motion dibatasi pada transisi ringan.
- Craftsmanship: **teruji sebagian** pada pratinjau; verifikasi penuh tetap pending sampai pengujian lokal XAMPP.
