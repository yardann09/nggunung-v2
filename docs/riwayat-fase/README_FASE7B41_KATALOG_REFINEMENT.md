# Nggunung.id V2 | Fase 7B-4.1

## Fokus

**Design Read:** Reading this as a rental catalog for Guest and User, in Outdoor Editorial / Field Notes visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

Perbaikan Katalog dilakukan pada salinan preview Nggunung.id V2. Tidak mengubah database atau logika checkout. Identitas Forest Green + Cream, Lora + DM Sans, pilihan tanggal sebelum cek stok, dan ketentuan satu alat atau satu paket per booking tetap berlaku.

### Perubahan dari Fase 7B-4

1. Banner Katalog lebih pendek (228 px desktop, min. 260 px mobile), berbeda fungsi dari hero Beranda.
2. Panel tanggal lebih ringkas di desktop; pada mobile tetap bertumpuk agar input mudah disentuh.
3. Pencarian, filter lanjut, kategori, hasil, dan grid produk ada dalam satu alur vertikal. Sidebar panjang yang lama dihapus.
4. Kategori hanya muncul dari baris database `categories`; tidak ada kategori palsu.
5. Pesan yang berbeda untuk database benar-benar kosong, pencarian tanpa hasil, dan kegagalan koneksi.
6. Kartu produk tetap menunjukkan harga/stok dari database, dan tidak membuat fitur keranjang multi-produk.
7. Header Katalog mobile dibuat lebih kompak, dengan label tindakan toggle tema tetap tersedia untuk pembaca layar.
8. CSS tambahan terpisah dan hanya diaktifkan untuk page `catalog`, supaya Detail Produk lama tidak berubah tanpa pengujian.

### Isi patch

- `resources/views/public/catalog.php` - template katalog baru.
- `app/Controllers/CatalogController.php` - penanda total produk sebelum filter untuk membedakan jenis empty state.
- `resources/views/layouts/public.php` - memuat CSS khusus Katalog versi 7B-4.1.
- `public/assets/css/phase7b41-catalog.css` - styling baru Katalog (scoped).
- `public/assets/js/phase7b4-catalog.js` - dukungan keyboard Escape dan state loading filter; mempertahankan galeri serta validasi detail produk.
- `public/assets/css/phase7b4-catalog.css` - stylesheet dasar yang telah digunakan pada Fase 7B-4.
- `public/assets/images/catalog/*.svg` - ilustrasi fallback kategori, bukan foto inventaris.
- `public/assets/images/hero-pendaki-*-f7b32.webp` - aset suasana pegunungan yang sebelumnya sudah disetujui.

## Pemasangan aman di Windows XAMPP

Folder sasaran **hanya**:

`C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`

1. Tutup tab website preview. Backup seluruh folder preview, atau minimal lima file source yang berubah.
2. Ekstrak `FASE7B41_PATCH_KATALOG_REFINEMENT.zip` ke folder sementara.
3. Salin direktori `app`, `resources`, dan `public` hasil ekstrak ke folder preview sesuai struktur subfolder yang sama. Izinkan Replace pada file yang namanya sama.
4. **Jangan** menyalin ke `alat-camping`, `alat-camping-http-test`, atau folder Nggunung.id V1. Jangan melakukan SQL import, truncate, atau seeding database.
5. Pastikan XAMPP Apache dan MySQL menyala. Periksa basis data aktif pada konfigurasi preview tanpa menyebarkan password.
6. Buka: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`
7. Tekan `Ctrl+0` agar zoom 100%, lalu `Ctrl+Shift+R` untuk hard refresh. Gunakan DevTools Responsive Design Mode pada 360, 390, 768, 1024, 1440 px.

Jika hasil belum berubah, cek tab Network untuk file `phase7b41-catalog.css?v=7b41-1` dan pastikan respons 200.

## Ekspektasi sesuai database

- `nggunung_v2_http_test` kosong: tampil **"Belum ada perlengkapan terdaftar"**. Ini benar dan tidak boleh diganti kartu fiktif.
- Produk nyata terdaftar: grid produk mengikuti data katalog, harga, stok berdasarkan tanggal, dan foto inventaris hanya bila tersedia.
- Filter tidak cocok: tampil **"Tidak ada perlengkapan yang cocok"**.
- Koneksi database gagal: tampil **"Katalog belum dapat dimuat"** disertai tindakan mencoba lagi.
- Tanpa tanggal valid: filter stok dinonaktifkan, tombol Cek Ketersediaan disabled lewat JS, dan server tetap memvalidasi input.

**Screenshot QA menggunakan data contoh sementara** untuk mengecek layout. Angka harga dan nama pada screenshot QA bukan pernyataan bahwa inventaris tersebut telah tersedia di database pengguna. Data contoh tidak termasuk dalam ZIP patch.

## Hasil pengujian di lingkungan ini

| Pemeriksaan | Hasil | Bukti / batasan |
|---|---|---|
| Sintaks 3 file PHP | PASS | `php -l` tidak menemukan kesalahan |
| Parsing CSS | PASS | 2 stylesheet, 0 parsing error tingkat stylesheet |
| Render katalog berisi data uji / kosong / tanpa hasil / error | PASS 20/20 | Chromium pada 360, 390, 768, 1024, 1440 px; data dari fixture non-database |
| Horizontal overflow | PASS 20/20 | `scrollWidth` tidak melampaui viewport |
| Ilustrasi kategori | PASS saat dimuat | Scroll ke kartu untuk memicu lazy-loading; seluruh `<img>` berhasil termuat |
| Interaksi keyboard, tanggal, filter, tema | PASS 16/16 | Chromium pratinjau offline |
| Kontrak halaman publik, login, dashboard, checkout dan aturan tanggal | PASS | `phase3a-unit` 8/8, `unit` 10/10, `phase4a-unit` 17/17, `account-menu-contract` 9/9, `dashboard-redesign-contract` 15/15 |
| MySQL XAMPP pengguna | BELUM DIUJI | Lingkungan pengguna tidak bisa diakses dari sini |
| Booking end-to-end setelah patch | BELUM DIUJI | Tidak ada booking dibuat atau database diubah |
| Semua state detail produk pada data nyata | BELUM DIUJI | Detail produk sengaja tidak dirombak pada patch Katalog ini |
| Delivery Gate Anti-Slop penuh | BELUM PASS | Perlu uji halaman nyata, kontras komponen, dan klik semua kontrol di XAMPP |

## Checklist manual sebelum menutup Fase 7B-4.1

- [ ] Header dan banner tidak tumpang tindih di desktop maupun mobile.
- [ ] Tampilan Katalog sudah sesuai pada 1440 px dan 390 px, zoom Firefox 100%.
- [ ] Form tanggal menerima periode valid, menolak akhir sebelum mulai, dan melakukan navigasi ke hasil.
- [ ] Pencarian nama produk berfungsi dari data asli.
- [ ] Klik chip kategori mengubah hasil dan mempertahankan tanggal.
- [ ] Filter lanjutan bisa dibuka dengan Enter dan ditutup dengan Escape.
- [ ] Empty state tidak menampilkan stok atau foto fiktif.
- [ ] Dark mode, focus indicator, dan menu mobile tetap berfungsi.
- [ ] Dari satu produk nyata, tombol "Lihat detail" membuka detail yang sesuai.
- [ ] Setelah login, satu alat/paket dapat melanjutkan alur booking tanpa perubahan stok yang keliru.

### Keputusan visual

Hero Beranda tetap full width, sedangkan hero Katalog lebih pendek karena tujuan halaman ini adalah menemukan produk. Konten memakai max-width 1280 px, sesuai keputusan terbaru pengguna (menggantikan angka awal 1200 px dalam dokumen desain). Filter tetap memiliki kemampuan pencarian dan sorting nyata, tetapi tidak lagi memakan area produk pada desktop. Pada mobile, kategori dibuat wrap supaya tidak menimbulkan overflow horizontal.

**Tidak ada foto inventaris, rating, harga, atau stok yang diciptakan untuk produksi.** Aset gambar yang dikirim adalah foto ilustrasi suasana pegunungan dan ilustrasi fallback kategori.
