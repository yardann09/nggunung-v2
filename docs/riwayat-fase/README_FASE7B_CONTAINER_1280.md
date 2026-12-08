# Nggunung.id V2 | Fase 7B: Container 1280 px

**Mode kerja**: Anti-Slop DURING (session override pada percakapan ini).

**Design Read**: Beranda untuk calon penyewa perlengkapan camping, bahasa visual *Mountain Editorial / Refined Outdoor*, dials **ENERGY 2 / RHYTHM 2 / MOTION 1**.

## Ruang lingkup patch

1. `public/assets/css/phase7b-mountain-home.css`
   - Menyatukan grid untuk header/navbar, konten hero, navigasi cepat, form tanggal, katalog, Paket Camping, artikel, dan footer dengan **container maksimal 1280 px**.
   - Hero background tetap **full-bleed**, tidak dibatasi container.
   - Menata gutter fleksibel 16–32 px untuk layar tablet/mobile/desktop.
   - Menambahkan gaya tombol katalog dengan tinggi minimal 44 px dan focus-visible.
2. `resources/views/public/home.php`
   - Mengubah tautan “Lihat semua perlengkapan” menjadi tombol-link visual yang tetap menuju route `katalog`.
   - Tidak mengubah aturan booking, query stok, harga, maupun database.

## Cara pasang pada Windows XAMPP

1. **Backup dua file lama terlebih dahulu**.
2. Ekstrak patch ke folder sementara, **jangan menimpa folder V1 atau HTTP Test**.
3. Salin kedua file sesuai posisi relatif ke proyek pratinjau:
   `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\`.
4. Izinkan **Replace** hanya pada dua file berikut:
   - `public\assets\css\phase7b-mountain-home.css`
   - `resources\views\public\home.php`
5. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`, gunakan zoom 100% (`Ctrl+0`), lalu refresh paksa (`Ctrl+Shift+R`).

## Pemeriksaan yang sudah dilakukan pada salinan lokal

- `php -l resources/views/public/home.php`: **PASS**.
- PHP server uji: **HTTP 200** untuk Beranda, tetapi akses data katalog mengembalikan state error yang memang diharapkan saat MySQL demo tidak tersedia pada lingkungan ini.
- Pratinjau Chromium **HTML offline** (CSS dan JS lokal di-inline) pada 360, 390, 768, 1024, 1440, dan 1920 px: **tidak ada horizontal overflow**, dan posisi section sejajar.
- Pada lebar 1440 px: lebar container 1280 px, margin 80 px kiri/kanan; batas isi form, katalog, dan Paket Camping pada x=112 dan x=1328.
- Tombol katalog: minimal 44 px, href katalog terpasang.
- Light/dark toggle: pergantian tema teruji pada pratinjau offline.
- **Belum diuji** di browser Firefox/XAMPP pengguna, belum diverifikasi untuk semua alur reservasi dan semua butir Delivery Gate Anti-Slop.

## Catatan visual dan data

- Gambar hero yang ada di proyek pratinjau **tidak diubah** oleh patch ini.
- Tidak menambahkan foto inventaris, produk, harga, testimoni, atau metrik rekaan.
- Jika katalog gagal dimuat, periksa koneksi MySQL pada proyek pratinjau secara terpisah; jangan mengubah database utama.
