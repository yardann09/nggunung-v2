# Nggunung.id V2 — Fase 7B: Sinkronisasi Hero dengan Mockup

Status: PATCH PRATINJAU untuk salinan `NGGUNUNG_V2_FASE7B_PREVIEW`, bukan rilis final.

## Yang berubah

- Hero Beranda menggunakan foto ilustratif baru dengan pendaki menghadap gunung.
- Browser memilih aset portrait pada layar dengan lebar maksimum 720 px (`<picture>`). Ini adalah gambar ilustrasi suasana, **bukan** foto inventaris.
- Empat pintasan di bawah hero sekarang memakai ikon SVG semantik, tetap menautkan route yang sama.
- Ukuran hero, overlay, dan panel tanggal diperhalus agar mendekati mockup yang disetujui.
- Paket Camping mempunyai ilustrasi suasana, tetap dengan teks dan tautan booking yang berasal dari sistem.
- `phase7b-mountain-home.css` memakai parameter cache `v=3` agar perubahan terambil setelah hard refresh.
- Tidak ada perubahan model, controller, tabel, aturan sewa, maupun inventaris.

## Pemasangan aman di Windows XAMPP

1. **Jangan ekstrak ke proyek V1 ataupun database utama.** Gunakan hanya `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`.
2. Buat backup folder `resources\views\public\home.php`, `resources\views\layouts\public.php`, dan `public\assets\css\phase7b-mountain-home.css` serta aset hero sebelumnya.
3. Ekstrak ZIP patch pada folder sementara, lalu salin isi `resources` dan `public` ke struktur yang sama dalam folder preview, ganti file yang diminta (jangan memindahkan seluruh folder proyek ke folder lain).
4. Jalankan Apache lalu kunjungi `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`.
5. Tekan Ctrl+0 untuk zoom 100% dan Ctrl+Shift+R untuk menyegarkan stylesheet/image. Dalam Network, pastikan `phase7b-mountain-home.css?v=3` serta hero desktop/mobile HTTP 200.

## Pengecekan manual yang wajib di Firefox/XAMPP

- 1440px: puncak gunung dan pendaki tampak, tulisan tidak tertutup, panel tanggal sejajar.
- 360px dan 390px: gambar portrait termuat, menu membuka/menutup via tombol dan Escape, tidak ada scroll horizontal.
- 768px/1024px: tidak ada panel terpotong, tombol katalog tetap navigasi ke route katalog.
- Tema Light/Dark pada Beranda: teks, card, ikon, dan visual tetap terbaca. Tema bertahan setelah reload.
- Isi kedua tanggal valid lalu klik “Cek Ketersediaan”: diarahkan ke katalog dengan tanggal yang dipilih; invalid form tidak dapat submit.
- Tombol “Lihat semua perlengkapan” membuka katalog.
- Periksa Console dan Network untuk error.

## Batasan dan bukti

- Server PHP lokal di lingkungan pengembangan membalas HTTP 200, dan ketiga aset gambar membalas HTTP 200.
- Syntax PHP, CSS parser, unit kontrak dashboard (15/15), menu akun (9/9), dan public route (8/8) berhasil diuji pada salinan kode.
- Browser otomatis di lingkungan pembuatan terblokir untuk alamat localhost maupun file://, sehingga **tampilan final dan breakpoint belum berhasil diverifikasi di browser tersebut**. Pemeriksaan Firefox/XAMPP di komputer pengguna tetap diperlukan.
- Jika Beranda menampilkan “Katalog belum dapat dimuat”, itu adalah masalah konfigurasi/koneksi database preview, bukan gambar hero. Jangan mengisi produk/stock dummy tanpa label atau mengubah database produksi untuk sekadar mengisi desain.

## Perubahan berkas

- `resources/views/public/home.php`
- `resources/views/layouts/public.php`
- `public/assets/css/phase7b-mountain-home.css`
- `public/assets/images/mountain-editorial-hero.webp` (diganti)
- `public/assets/images/mountain-editorial-hero-mobile.webp` (baru)
- `public/assets/images/mountain-scenery-camping.webp` (baru, ilustrasi paket)
