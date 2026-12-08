# Nggunung.id V2 — Fase 7B-3.1: Final Hero Composition

**Status:** patch siap diuji pada salinan `NGGUNUNG_V2_FASE7B_PREVIEW`. Belum diterapkan atau diuji pada XAMPP milik pengguna.

## Design Read

Reading this as: Beranda publik untuk calon penyewa alat camping, dalam bahasa visual Mountain Editorial / Refined Outdoor, dengan ENERGY 2 / RHYTHM 2 / MOTION 1.

## Perbaikan dan alasan visual

- **Foto desktop baru:** pendaki duduk di sisi kanan dengan kaki dan tas lebih utuh terlihat; puncak gunung tetap menjadi fokus kedua. Gambar hero bersifat ilustrasi suasana, bukan dokumentasi inventaris/lokasi nyata.
- **Komposisi mobile:** tetap memakai aset foto portrait, tetapi diposisikan lebih kanan; CTA utama dan sekunder disusun vertikal agar tidak bertabrakan dengan figur serta lebih mudah dibaca pada 360–390 px.
- **Navbar/hero:** foto full-bleed tetap berada di belakang header transparan dengan ruang aman untuk judul; konten utama mengikuti grid maksimal 1280 px.
- **Keadaan interaktif:** tindakan dan aturan tanggal dari kode lama tidak diubah. CTA menggunakan tautan HTML sungguhan; menu mendukung keyboard dan Escape.
- **Warna dan tipografi:** Forest Green + Cream serta Lora + DM Sans seperti pilihan visual sesi ini. Perbedaan rekomendasi font di DESIGN.md tetap harus diselaraskan dalam dokumentasi proyek sebelum rilis final.

## Isi patch

1. `resources/views/public/home.php`: referensi gambar versi `f7b31`.
2. `resources/views/layouts/public.php`: versi stylesheet `?v=7b31` untuk mencegah cache lama.
3. `public/assets/css/phase7b-mountain-home.css`: perubahan framing desktop/mobile dan tata letak CTA responsif, dibatasi ke Beranda.
4. `public/assets/images/hero-pendaki-desktop-f7b31.webp`: gambar pegunungan dan pendaki yang lebih utuh, 1672 × 941 px.
5. `public/assets/images/hero-pendaki-mobile-f7b31.webp`: gambar portrait khusus mobile, 1086 × 1448 px.

## Cara memasang (hanya preview)

1. **Jangan menimpa** `alat-camping` (V1 atau basis lain), `alat-camping-http-test`, atau database mana pun.
2. Buka `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`.
3. Backup file berikut ke folder lain: `resources\views\public\home.php`, `resources\views\layouts\public.php`, `public\assets\css\phase7b-mountain-home.css`.
4. Ekstrak ZIP patch ke folder sementara, lalu salin folder `resources` dan `public` ke folder preview. **Replace** hanya ketiga file lama di atas; dua gambar berakhiran `f7b31` merupakan file baru.
5. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`, tekan `Ctrl+0` lalu `Ctrl+Shift+R`.
6. Jika gambar lama masih muncul, lihat `View Source` dan pastikan nama aset adalah `hero-pendaki-desktop-f7b31.webp` dan `hero-pendaki-mobile-f7b31.webp` serta URL gambar tidak 404.

## Pemeriksaan yang benar-benar dijalankan

- PHP lint `home.php` dan `public.php`: PASS.
- Server PHP lokal: halaman Beranda HTTP 200; kedua gambar HTTP 200.
- Render HTML hasil PHP menggunakan Chromium offline (bukan browser XAMPP pengguna) pada 360, 390, 768, 1024, 1440, 1920 px: tidak ada overflow horizontal dan tidak ada error JS.
- `<picture>` menampilkan sumber portrait pada 360/390 px, dan sumber landscape pada 768/1024/1440/1920 px.
- Navigasi mobile: Enter membuka menu dan Escape menutup kembali. CTA `Rencanakan Sewamu` memfokuskan tanggal mulai.
- Input tanggal: disabled ketika kosong atau salah, enabled saat valid, dan pesan 1 hari inklusif tampil.
- Toggle tema: dapat berubah ke dark pada pratinjau.

## Belum diuji, jangan diklaim PASS

- Firefox/XAMPP pengguna: belum.
- Regresi alur login, checkout, stok, pembayaran simulasi, pembatalan, transaksi berbasis data: belum diuji ulang pada revisi ini.
- Semua state server (error MySQL, loading, sukses booking, empty riwayat), pengukuran WCAG 2.2 AA dan keyboard lintas role: belum.
- Delivery Gate Anti-Slop penuh: **PENDING**, karena pemeriksaan menyeluruh pada sistem aktif belum dilakukan.

## Pengujian lokal yang disarankan

- Firefox pada zoom 100%, breakpoint 360 / 390 / 768 / 1024 / 1440 px.
- Pastikan foto pendaki tidak berbenturan dengan teks/tombol, puncak gunung tidak terpotong oleh navbar, dan panel tanggal muncul tepat setelah hero.
- Keyboard: Tab, Shift+Tab, Enter, Escape, focus-visible dan menu mobile.
- Kedua tema: periksa kontras judul, tombol, label, error, empty, disabled; refresh untuk memastikan tema tersimpan.
- Cek stok tanpa akun, lalu redirect login dari checkout dan proses booking pada lingkungan demo berdata.

## Rollback

Kembalikan tiga file yang telah dibackup. Kedua gambar baru tidak perlu dihapus jika tidak lagi dirujuk. Tidak ada migrasi atau perubahan database pada patch ini.
