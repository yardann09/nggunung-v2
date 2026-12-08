# Nggunung.id V2 | Fase 7B-3.3: Final polish hero desktop

**Mode:** Anti-Slop DURING (hanya sesi ini). **Target:** salinan preview XAMPP saja.

## Design Read
Reading this as: Beranda publik untuk calon penyewa, dengan bahasa visual Mountain Editorial / Refined Outdoor, dials ENERGY 2 / RHYTHM 2 / MOTION 1.

## Perubahan minimal
- Di desktop >= 981 CSS px, foto hero dimulai 24–36 px lebih rendah *di belakang navbar*. Gunung mendapat ruang di atas puncak, sambil mempertahankan pendaki dan tinggi hero.
- Pada desktop superlebar >=1600 CSS px, focal point `object-position` menjadi `50% 18%` agar crop lebih mendahulukan area langit/puncak.
- Di desktop 981–1599 CSS px focal point menjadi `50% 28%`.
- **Mobile 360/390 px dan tablet <=980 CSS px tidak diubah**. Tidak ada perubahan markup Beranda, gambar, JS, form, CTA, PHP bisnis, database, stok, dan autentikasi.
- Query versi stylesheet di `public.php` menjadi `v=7b33` supaya Firefox tidak memakai cache CSS lama.
- Tidak menambah aset ataupun konten fiktif.

## Isi ZIP
1. `public/assets/css/phase7b-mountain-home.css`
2. `resources/views/layouts/public.php`
3. `README_FASE7B33_DESKTOP_MICRO_POLISH.md`

## Pemasangan (aman)
1. Jangan menimpa proyek `alat-camping` (V1), `alat-camping-http-test`, maupun database.
2. Target salinan preview: `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`.
3. Backup kedua file di atas terlebih dahulu ke luar folder target.
4. Ekstrak ZIP ke folder sementara; salin kedua file ke jalur yang sama pada preview dan setujui Replace **hanya** untuk dua file tersebut.
5. Jalankan XAMPP Apache, lalu buka:
   `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`
6. Firefox: `Ctrl + 0` (zoom 100%), lalu `Ctrl + Shift + R` (hard refresh). Pada Network pastikan `phase7b-mountain-home.css?v=7b33` terunduh.
7. Bandingkan desktop 1024, 1440, 1920 CSS px; konfirmasi puncak tidak tertutup, pendaki utuh dan kartu tanggal tidak bergeser.
8. Bandingkan mobile 360 dan 390 CSS px terhadap versi sebelumnya, keyboard, tombol CTA, light/dark serta keadaan error/empty yang relevan.

## Hasil pemeriksaan lokal
- PHP lint pada layout dan template: PASS.
- CSS scope desktop terverifikasi lewat browser offline; pada 360/390/768 lebar & posisi hero sama dengan baseline dalam hasil evaluasi.
- Tidak ada horizontal overflow pada 360, 390, 768, 1024, 1440, 1920, 2340 px dalam pratinjau HTML offline.
- Belum diuji pada Firefox/XAMPP milik pengguna; bukan sertifikasi WCAG atau Delivery Gate penuh.

## Rollback
Kembalikan kedua file backup. Aset gambar dan konfigurasi database tetap tidak berubah.
