# Nggunung.id V2 — Pratinjau UI/UX Fase 7B

Ini adalah **salinan terpisah untuk audit dan pratinjau Beranda**, bukan rilis publik dan bukan redesign seluruh halaman.

## Yang diperbarui

- `resources/views/public/home.php`: hero Mountain Editorial, navigasi pintas, tanggal date-first, katalog berbasis database, alur sewa, dan pengantar artikel.
- `public/assets/css/phase7b-mountain-home.css`: gaya Beranda responsif berbasis token light/dark yang sudah ada.
- `public/assets/images/mountain-editorial-hero.webp`: gambar latar asli hasil generasi, **ilustrasi suasana**, bukan foto lokasi atau inventaris nyata.
- `public/assets/images/gear-illustration-placeholder.svg`: fallback ilustrasi ketika produk belum memiliki foto; diberi label bukan foto barang.
- `resources/views/layouts/public.php`: memuat stylesheet Fase 7B hanya pada Beranda; keterangan footer diperbarui.
- `resources/views/components/date-form.php`: menghapus pesan fase lama yang mengatakan reservasi belum tersedia.
- `config/database.php`: **khusus pada ZIP pratinjau**, database bawaan diubah ke `nggunung_v2_http_test` agar tidak menargetkan `nggunung_v2_clean`.

Backend reservasi, model, middleware, stok, dan struktur database **tidak diubah**. Setiap booking tetap satu alat atau satu paket.

## Cara mencoba di XAMPP

1. Simpan cadangan proyek lama. **Jangan ekstrak menimpa** `alat-camping`, `alat-camping-http-test`, atau Nggunung V1.
2. Ekstrak ZIP ke folder baru `C:\xampp\htdocs\nggunung-v2-fase7b-preview\`.
3. Jalankan Apache dan MySQL pada XAMPP, lalu buka `http://localhost:8080/nggunung-v2-fase7b-preview/public/index.php?r=beranda`.
4. Konfigurasi default memakai `nggunung_v2_http_test`. Jika ada `config/database.local.php`, isinya akan menimpa default; cek dahulu sebelum mengakses fitur pengubahan data.
5. Database HTTP Test diketahui memiliki akun uji tetapi **belum memiliki produk dan booking**. Hal ini menyebabkan empty state. Untuk melihat katalog berdata, gunakan database demo yang terpisah **setelah kamu memastikan tidak merusak data yang sedang dipakai**.
6. Periksa tampilan di 360, 390, 768, 1024, 1440 px, light/dark, Tab/Enter/Escape, dan alur klik navigasi. Laporkan console error jika ada.

## Batasan verifikasi

- PHP lint: PASS untuk file terkait (serta lint seluruh file PHP pada audit awal).
- Kontrak dashboard lama: 15/15 PASS; tidak menguji tampilan dashboard baru karena belum diubah.
- Uji pratinjau HTML offline di Chromium: lima lebar tidak meluber, gambar ter-decode, tidak ada JS pageerror; menu mobile dan toggle tema berhasil. Ini **bukan** uji langsung terhadap instalasi Windows XAMPP.
- Koneksi MySQL lokal pengguna, validasi stok, pemesanan, dan keamanan setelah perubahan: belum diuji ulang di lingkungan pengguna.
- Seluruh gambar mockup yang menampilkan harga, produk, testimoni, atau statistik tidak dijadikan data toko. Hanya gambar suasana original yang dipakai.

## Langkah Fase 7B berikutnya

1. Rapikan shared navigation agar `Guest/User/Staff/Admin` tidak mengalami menu ganda.
2. Redesign Katalog dan Detail Alat/Paket dengan fallback foto dan data asli.
3. Revisi Checkout, akun User, lalu dashboard Staff dan Admin secara bertahap.
4. Ulangi pengujian regresi dan Delivery Gate Anti-Slop sebelum menyatakan rilis siap.
