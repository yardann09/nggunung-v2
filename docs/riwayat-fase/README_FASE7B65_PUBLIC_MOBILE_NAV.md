# Fase 7B-6.5 — Public Mobile Navigation Polish

## Design Read
Jenis: panel navigasi publik mobile. Audiens: Guest, User, Staff, Admin yang mengunjungi halaman publik. Bahasa visual: Mountain Editorial/Refined Outdoor, Forest Green & Cream, Lora + DM Sans; ENERGY 2 / RHYTHM 2 / MOTION 1. Anti-Slop DURING adalah override sesi; hanya core referensi yang dipakai.

## Isi patch
- `resources/views/layouts/public.php`: ikon SVG dekoratif untuk lima link yang sudah ada; tetap menggunakan `<a>`, aria-current dan route PHP asli; CSS baru dimuat paling akhir.
- `public/assets/css/phase7b65-public-mobile-nav.css`: panel menu publik di bawah header untuk <=980px, ikon kecil, satu pill aktif, fokus keyboard dan reduced motion. Tidak berlaku untuk workspace `.is-f7w`.
- `public/assets/js/app.js`: menu ditutup saat klik di luar, Escape (fokus kembali), klik link dan perubahan breakpoint. Tidak mengubah bagian validasi tanggal, booking, atau tema.

## Pemasangan
**Prasyarat:** folder `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` sudah memakai patch Fase 7B-6.4. Backup file yang sama dahulu. Salin folder `resources` dan `public` dari ZIP ke folder preview (Replace hanya file yang sama); tidak perlu SQL/migrasi. Setelah itu Ctrl+0 dan Ctrl+Shift+R di Firefox.

## QA lokal yang harus dijalankan
1. Lebar 360, 390, 768, 1024 dan 1440px, zoom 100%; pada <=980px klik Menu, pastikan panel tidak melebar/menutupi tombol header; pada desktop lima tab tetap di tengah.
2. Menu terbuka, klik di luar: tertutup. Buka lagi, Escape: tertutup dan fokus kembali ke Menu. Tab/Enter: link dan fokus terjangkau. Klik link: navigasi bekerja.
3. Uji Guest/User/Admin/Staff di halaman publik; pada Katalog, Sewa Perlengkapan ditandai aktif; pada Paket Camping tab yang aktif berubah. Cek light/dark, reload dan reduced motion.
4. Di workspace Staff/Admin, drawer dan tautan Katalog Publik tetap seperti versi sebelumnya.
5. Jika hasil berbeda, rollback tiga file dari backup. Jangan ubah database V1, V2 atau HTTP Test.

## States dan batasan
Closed/open/active/focus telah dirancang. Kondisi error halaman, loading transaksi, success booking, disabled checkout tetap milik halaman terkait dan tidak diubah. Pengujian browser XAMPP milik pengguna serta Delivery Gate Anti-Slop keseluruhan tetap PENDING sampai ada bukti.
