# Nggunung.id V2 | Fase 7B-3.2: Hero Framing Final

**Status:** siap dipasang dan diuji pada **salinan preview**, belum diterapkan langsung pada XAMPP pengguna atau disetujui sebagai release final.

## Design Read
Reading this as: Beranda publik untuk calon penyewa alat camping, dalam bahasa visual Mountain Editorial / Refined Outdoor, dengan ENERGY 2 / RHYTHM 2 / MOTION 1. Mode Anti-Slop DURING berlaku pada sesi ini. Warna Forest Green/Cream dan tipografi tetap mengikuti implementasi baseline, tanpa perubahan keputusan brand.

## Apa yang diubah
- **Desktop:** ganti gambar hero dengan foto suasana original lebih lebar (`hero-pendaki-desktop-f7b32.webp`). Pendaki dibuat lebih kecil dalam bingkai, duduk terlihat sampai kakinya, dan puncak gunung tetap terbuka. `object-position` diselaraskan agar subjek berada dalam area gambar yang aman.
- **Mobile:** gambar portrait tetap dari versi 7B-3.1, diberi nama baru agar cache tidak mengembalikan aset lama. Posisi fokus diubah ke `100% 0%` agar pendaki lebih ke dalam bingkai tanpa menimpa tombol.
- **Markup:** nama aset dan ukuran intrinsik gambar disesuaikan pada `<picture>`; CSS version query menjadi `?v=7b32`.
- Tidak mengubah routing, form tanggal, controller, model, stok, booking, database, harga, atau autentikasi.
- Kedua foto adalah **ilustrasi suasana hasil generasi**, bukan dokumentasi lokasi, pelanggan, maupun inventaris sewa.

## Isi ZIP

- `resources/views/public/home.php`
- `resources/views/layouts/public.php`
- `public/assets/css/phase7b-mountain-home.css`
- `public/assets/images/hero-pendaki-desktop-f7b32.webp`
- `public/assets/images/hero-pendaki-mobile-f7b32.webp`

## Cara memasang pada salinan preview

1. Target **hanya** `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`; jangan menimpa `alat-camping`, `alat-camping-http-test`, atau database apa pun.
2. Backup ketiga file PHP/CSS tersebut ke direktori di luar target.
3. Ekstrak `FASE7B32_PATCH_HERO_FRAMING.zip` ke folder sementara.
4. Salin folder `resources` dan `public` dari patch ke root folder preview, pertahankan struktur, dan **Replace hanya tiga file lama**. Dua berkas `.webp` adalah aset tambahan.
5. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda` di Firefox. Gunakan zoom 100% (`Ctrl+0`) lalu hard reload (`Ctrl+Shift+R`).
6. Di DevTools Network pastikan gambar `hero-pendaki-desktop-f7b32.webp` atau `hero-pendaki-mobile-f7b32.webp` tampil dengan status 200; stylesheet harus `phase7b-mountain-home.css?v=7b32`.
7. Uji 360/390/768/1024/1440 px. Periksa pendaki, gunung, jarak tombol, fokus keyboard, light/dark, serta form tanggal.

## Pemeriksaan yang dijalankan oleh asisten

- `php -l` pada `home.php`, `public.php`, dan `index.php`: **PASS**.
- PHP built-in server: GET Beranda **200** dan GET masing-masing dua gambar **200**.
- Chromium, HTML hasil render PHP, dalam pratinjau offline: 360, 390, 768, 1024, 1440, 1920 px, tanpa overflow horizontal; gambar responsive ter-decode; tidak ada pageerror JavaScript.
- Interaksi di pratinjau: mobile menu bisa dibuka lalu ditutup dengan Escape, CTA utama menargetkan tanggal mulai, form tidak dapat dikirim sebelum tanggal valid, dan toggle tema berubah ke dark.
- Screenshot nyata hasil pratinjau offline: `F7B32_ACTUAL_1440.png` dan `F7B32_ACTUAL_390.png`. Ini **bukan** screenshot situs pada komputer pengguna.

## Belum diuji

- Tampilan pada Firefox/XAMPP pengguna dengan zoom 100%.
- Kontras resmi WCAG 2.2 AA, seluruh keadaan error/loading/success/disabled lintas halaman, dan regresi backend setelah revisi.
- Delivery Gate Anti-Slop penuh. Jangan menyebut patch ini sudah siap deployment publik.

## Rollback

Kembalikan tiga file backup. Dua gambar baru dapat dibiarkan karena tidak dirujuk lagi. Tidak ada perubahan database.
