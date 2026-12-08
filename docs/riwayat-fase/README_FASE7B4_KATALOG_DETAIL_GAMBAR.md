# Nggunung.id V2 — Fase 7B-4: Katalog, Detail Alat & Paket

**Mode kerja:** Anti-Slop DURING (session override), core reference.
**Target:** `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` saja.
**Jangan pasang di:** Nggunung.id V1, `alat-camping`, atau `alat-camping-http-test`.

## Design Read

- **Halaman:** katalog, detail alat, detail paket (Guest dan User).
- **Tugas utama:** memilih satu alat/paket berdasarkan tanggal dan ketersediaan nyata, bukan keranjang multi-produk.
- **Bahasa visual:** Mountain Editorial / Refined Outdoor, Forest Green + Cream, Lora + DM Sans.
- **Dials:** ENERGY 2, RHYTHM 2, MOTION 1.
- **Container:** 1280 px sesuai persetujuan pengguna, dengan padding responsif.

## Yang berubah

1. Katalog memakai banner foto suasana, tanggal di atas, sidebar filter, kartu produk 4:3, sorting **nama/harga yang nyata** dan filter stok hanya setelah tanggal valid.
2. Detail alat dan paket memakai foto inventaris dari tabel `product_images` **jika file lokal yang valid memang ada**. Jika tidak ada, tampil ilustrasi kategori + keterangan **bukan foto barang**. Tidak ada foto produk, rating, testimonial, harga, stok, atau ulasan fiktif.
3. Detail paket membaca daftar komponen dari tabel `package_components`. Jika tidak ada, tampil pemberitahuan jujur; tidak mengarang isi paket.
4. Harga, status stok, tanggal, jumlah 1–10, durasi inklusif, estimasi, dan akses checkout tetap dihitung/ditentukan server. Satu booking tetap untuk satu alat atau satu paket. Checkout hanya aktif bila server menyatakan stok cukup.
5. CSS dan JS baru ditambahkan hanya untuk katalog/detail. Beranda lama tidak dirombak; ilustrasi yang tepat digunakan pada kartu Beranda jika foto asli tidak ada.
6. Koneksi database di **salinan preview ini saja** diberi guard `nggunung_v2_http_test`, menyesuaikan `config/database.php`. Jangan arahkan salinan preview ke database V1, demo, atau database produksi.

## Paket gambar

- 7 ilustrasi vektor original di `public/assets/images/catalog/`: `tent.svg`, `bag.svg`, `cook.svg`, `light.svg`, `sleep.svg`, `package.svg`, `gear.svg`.
- Hero katalog memakai aset pegunungan yang sebelumnya sudah disetujui; foto suasana tambahan pada detail memakai `mountain-scenery-camping.webp`.
- Setiap gambar ilustratif diberi keterangan. Jangan gunakan gambar tersebut untuk mengklaim produk tertentu tersedia.

## Pasang aman di Windows 11 / XAMPP

1. Pastikan preview Fase 7B-3.3 di `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` sudah bekerja.
2. **Backup** folder preview: salin ke nama berbeda di luar `htdocs` atau buat ZIP cadangan. Jangan menghapus database.
3. Ekstrak `FASE7B4_PATCH_KATALOG_DETAIL_GAMBAR.zip` ke folder sementara (misalnya Desktop).
4. Di hasil ekstraksi terdapat folder `app`, `public`, `resources`, dan README. Salin ketiga folder ke **akar folder preview yang sama**, pertahankan struktur subfolder. Setujui *Replace* hanya untuk file-file yang sama.
5. Pastikan file ini tersedia:
   - `public/assets/css/phase7b4-catalog.css`
   - `public/assets/js/phase7b4-catalog.js`
   - `public/assets/images/catalog/tent.svg` (dan enam ilustrasi lainnya)
   - `resources/views/public/catalog.php`, `product-detail.php`
   - `app/Core/Database.php` (guard **HTTP Test**)
6. Jalankan Apache dan MySQL dari XAMPP. Buka:
   - Katalog: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`
   - Paket: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog&kind=package`
   - Detail: buka **Lihat detail** dari kartu produk nyata. Jika database tidak berisi produk, jangan mengarang ID.
7. Firefox: `Ctrl + 0` (zoom 100%) lalu `Ctrl + Shift + R`. Uji lebar 360, 390, 768, 1024, 1440 px; keyboard, Escape filter, light/dark, tanggal, empty/error/disabled, dan transisi ke checkout jika data nyata tersedia.

### Penting: database HTTP Test kosong

Data pengujian sebelumnya: 3 user, 0 produk, 0 booking, 0 inventaris. Jadi **hasil nyata yang benar adalah empty state**, bukan gambar kartu dan harga dari mockup. Screenshot QA yang dilampirkan memakai fixture berlabel `data uji`, **tidak dimasukkan ke ZIP** dan tidak menambah data MySQL.

Jika masih muncul **“Katalog belum dapat dimuat”**, periksa MySQL berjalan, DB `nggunung_v2_http_test` ada, kredensial lokal benar, dan `app/Core/Database.php` mengizinkan **hanya** `nggunung_v2_http_test`. Jangan mengganti ke DB utama untuk mengatasi pesan error.

### Memasang foto inventaris nyata (tahap berikutnya)

Kartu baru mendukung baris `product_images` dengan `image_path` lokal di folder publik terproteksi, seperti `uploads/products/namafile.webp` (file fisiknya ada di `public/uploads/products/`). Pengunggahan/edit media Admin belum diaudit atau dibuat pada patch ini. Gunakan foto yang dimiliki/berlisensi saja; jangan menambah baris database tanpa workflow yang telah diverifikasi.

## Pemeriksaan yang benar-benar dijalankan

- **PASS** lint 10 file PHP revisi dan sintaks JS baru.
- **PASS** 25 kombinasi halaman `catalog`, `detail`, `package`, `empty`, `error` × 360/390/768/1024/1440 px pada pratinjau HTML offline (tanpa overflow horizontal dan tanpa error JavaScript).
- **PASS** 8 interaksi: tema, Escape panel filter, validasi tanggal/jumlah, disabled checkout, pergantian foto galeri saat foto benar-benar tersedia.
- **PASS** test lama: 8/8 Phase 3A, 17/17 Phase 4A, 15/15 Dashboard, 9/9 Account Menu.
- **PASS** penolakan lima contoh path gambar berbahaya; gambar fallback diberi label.
- **BELUM DIUJI:** HTTP/MySQL pada XAMPP pengguna, bukti foto inventaris nyata, pemesanan end-to-end, screenshot asli Firefox, pengujian aksesibilitas WCAG penuh, Delivery Gate Anti-Slop final.

## State dan aksesibilitas

- **Loading:** tombol filter dan pemeriksaan estimasi masuk state “Menerapkan…”/“Memeriksa…” pada submit valid.
- **Empty:** katalog tanpa produk atau filter tidak cocok menampilkan pesan dan tautan reset.
- **Error:** kegagalan database ditampilkan aman, tanpa stack trace; data filter dipertahankan.
- **Success:** bila server mengembalikan periode valid, tampil stok/estimasi dan checkout hanya jika cukup.
- **Disabled:** stok kosong tidak bisa checkout; tanggal tidak valid dan stok belum dicek tidak mengaktifkan reservasi.
- **Keyboard:** form native, elemen `<details>` dapat dibuka keyboard, Escape menutup panel filter mobile, fokus terlihat, tombol galeri punya `aria-pressed`.
- **Tema:** token light/dark digunakan untuk input, kartu, status, dan border.

## Rollback

Kembalikan cadangan file PHP/CSS/JS serta `app/Core/Database.php` dari folder preview. Database tidak diubah oleh patch ini.
