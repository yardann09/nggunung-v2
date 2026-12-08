# Nggunung.id V2 - Fase 7B-4.2

## Detail Produk dan Detail Paket: Mountain Editorial

**Mode desain:** Anti-Slop DURING (pilihan sesi percakapan).  
**Design Read:** halaman keputusan sewa untuk Guest dan User; Forest Green + Cream; Lora + DM Sans; ENERGY 2 / RHYTHM 2 / MOTION 1.  
**Status:** patch siap dipasang ke salinan preview dan diuji lagi dalam Firefox/XAMPP. Ini **bukan** hasil uji langsung terhadap database milik pengguna.

### Isi patch

| File | Perubahan |
|---|---|
| `app/Controllers/ProductController.php` | Memperbaiki pengenal halaman dari `product` menjadi `product-detail` agar CSS/JS Detail dimuat oleh layout. Tidak mengubah perhitungan stok atau booking. |
| `resources/views/public/product-detail.php` | Detail produk/paket, galeri yang jujur, daftar komponen dari database, input tanggal dan jumlah, status stok, estimasi, dan CTA checkout. |
| `resources/views/layouts/public.php` | Memuat CSS dan JS Detail Fase 7B-4.2 hanya pada halaman yang tepat. |
| `public/assets/css/phase7b42-detail.css` | Visual responsive dan kedua tema khusus Detail, tanpa menimpa CSS katalog. |
| `public/assets/js/phase7b42-detail.js` | Galeri asli dapat diperbesar, Escape untuk menutup; perubahan tanggal/jumlah menonaktifkan checkout sampai stok diperiksa ulang. |
| `public/assets/images/catalog/*.svg` | Tujuh ilustrasi fallback berlabel jelas, bukan foto stok nyata. |
| `public/assets/images/mountain-scenery-camping.webp` | Ilustrasi suasana untuk halaman paket, bukan foto paket/inventaris. |

Semua jalur dalam ZIP relatif terhadap akar proyek preview. **Tidak ada data akun, kredensial, query INSERT, data produk contoh, SQL dump, atau database dalam patch.**

### Cara memasang tanpa menimpa V1

1. Pastikan salinan aktif ada di `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` dan Fase 7B-4.1 sudah terpasang.
2. Backup folder preview atau minimal 3 file yang akan ditimpa: `app/Controllers/ProductController.php`, `resources/views/public/product-detail.php`, dan `resources/views/layouts/public.php`.
3. Ekstrak ZIP ini ke folder sementara.
4. Salin folder `app`, `resources`, dan `public` ke akar folder preview dengan struktur folder tetap sama. Pilih **Replace** untuk file yang sama.
5. Di Firefox, buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`, tekan `Ctrl+0` (zoom 100%) dan `Ctrl+Shift+R`.
6. Untuk membuka Detail, klik **Lihat detail** pada produk/paket yang **benar-benar terdaftar**. URL detail memakai route `r=produk` dan parameter `id` yang berasal dari database, bukan ID contoh.

**Perhatian:** apabila `nggunung_v2_http_test` masih memiliki **0 produk**, halaman Detail memang belum dapat dibuka dari katalog. Ini perilaku benar. Jangan menambahkan ID dummy atau produk fiktif hanya agar screenshot menyerupai mockup. Untuk uji stok end-to-end, gunakan data demo terpisah yang telah diotorisasi.

### Keputusan antarmuka

- Detail produk: nama dan harga lebih dulu pada mobile, diikuti gambar, form periksa stok, lalu aturan sewa.
- Detail paket: isi paket berasal dari `package_components`. Jika belum tercatat, tampilkan pesan eksplisit, bukan daftar rekaan.
- Foto inventaris: tampil hanya jika lokasi file produk lokal valid dan ada di `product_images`. Jika tidak, tampil ilustrasi dengan label.
- Harga per hari berasal dari `daily_price`. Total estimasi menggunakan perhitungan dari controller: `harga × hari inklusif × jumlah`.
- Form mempertahankan aturan 1 sampai 10 unit dan durasi 1 sampai 30 hari inklusif. Server memvalidasi kembali tanggal dan stok.
- Bila tanggal/jumlah diedit setelah pemeriksaan, CTA checkout yang sebelumnya valid diblokir sampai pengguna mengirim permintaan pemeriksaan lagi.
- Tidak membuat keranjang multi-produk, rating palsu, diskon, atau klaim inventaris yang tidak ada.

### Hasil pengujian yang benar-benar dijalankan

- PHP lint: **PASS** untuk controller, template detail, dan layout.
- JavaScript syntax: **PASS**.
- Pengujian render HTML hasil PHP dengan CSS/gambar tersemat: **30/30 PASS** untuk 6 keadaan × 5 breakpoint (`360`, `390`, `768`, `1024`, `1440` px), tanpa overflow horizontal, gambar rusak, atau error JavaScript. Keadaan: produk tersedia, belum memilih tanggal, stok habis, input salah; paket tersedia dan paket belum memilih tanggal.
- Tampilan dasar light/dark: diuji secara visual melalui variabel `data-theme`, nilai background berbeda dan benar.
- Pengujian interaksi: pergantian jumlah setelah quote menonaktifkan checkout; memulihkan nilai mengaktifkan kembali; tanggal salah membuat submit invalid; dialog galeri membuka dan menutup dengan Escape. **PASS** pada pratinjau terisolasi.
- Pengujian regresi tanpa database: `tests/unit.php`, `tests/phase3a-unit.php` (8/8), `tests/phase3b-unit.php` (16/16), `tests/phase4a-unit.php` (17/17), `tests/dashboard-redesign-contract.php` (15/15), dan `tests/account-menu-contract.php` (9/9): semua exit code 0.
- Pengenal halaman `page=product-detail` diverifikasi sama dengan selektor di layout.

### Belum diuji, jangan diberi status PASS

- Browser Firefox dan server Apache/MySQL di komputer pengguna.
- Detail dengan data produk dan foto inventaris riil, koneksi PDO, keterkaitan komponen paket, transaksi booking end-to-end, dan konflik stok bersamaan.
- Pengujian aksesibilitas komprehensif, termasuk audit kontras otomatis di seluruh state dan WCAG penuh.
- Delivery Gate Anti-Slop penuh / rilis publik.

### Checklist manual Firefox dan XAMPP

1. Buka detail produk nyata dari Katalog, bukan dengan ID perkiraan. Periksa judul, harga per hari, deskripsi, dan label foto/ilustrasi.
2. Pilih tanggal mulai dan akhir, serta jumlah. Klik **Periksa stok dan estimasi**. Periksa durasi inklusif (misalnya 9 sampai 16 Desember = 8 hari).
3. Pastikan CTA checkout **disabled** sebelum ada stok terverifikasi atau ketika stok tidak cukup.
4. Jika CTA sudah aktif, ubah jumlah tanpa mengirim form. Pastikan ada peringatan dan checkout tidak dapat dibuka sampai pemeriksaan diulang.
5. Untuk paket, periksa isi paket sesuai baris `package_components`; jangan menganggap ilustrasi suasana sebagai foto inventaris.
6. Uji 360, 390, 768, 1024, 1440 px, kedua tema, Tab/Enter, galeri (jika foto riil tersedia), dan Escape.
7. Jika ada error, tangkap screenshot layar dan tab Network/Console. Jangan mengubah database utama atau Nggunung.id V1.

### Delivery Gate: pelaporan jujur

- **PASS terbatas:** sintaks, jalur aset, markup state, render offline, keyboard dialog, tidak ada overflow pada pratinjau, dan regresi non-DB tersebut di atas.
- **PENDING:** pengujian XAMPP, koneksi produk riil, transaksi sewa, foto produk sebenarnya, aksesibilitas penuh, dan Delivery Gate Anti-Slop penuh.

Keputusan revisi ini tidak mengubah identitas visual, aturan reservasi, atau database.
