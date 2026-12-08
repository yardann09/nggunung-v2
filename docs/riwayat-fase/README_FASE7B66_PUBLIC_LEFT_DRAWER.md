# Nggunung.id V2 — Fase 7B-6.6: Public Mobile Left Drawer

## Target pemasangan

`C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`

Patch **incremental**: pasang di atas Fase 7B-6.5. Jangan gunakan pada Nggunung.id V1 atau `alat-camping-http-test`. Backup source sebelum menimpa.

## Design Read

- Jenis: navigasi publik untuk Beranda, Katalog, Paket Camping, Panduan, dan Cek Booking.
- Audiens: Guest, User, Staff, Admin ketika berada di halaman publik.
- Visual: Forest Green & Cream, Lora + DM Sans; drawer kiri hanya pada <= 980 px.
- Dials: ENERGY 2, RHYTHM 2, MOTION 1; reduce motion respected.
- Mode: Anti-Slop DURING session override, memakai core referensi proyek.

## Isi patch

- `resources/views/layouts/public.php`: tambah backdrop dan tombol tutup dalam nav; muat CSS baru.
- `public/assets/js/app.js`: kontrol open/close, Escape, klik overlay, focus trap, kunci scroll, restore focus, desktop breakpoint.
- `public/assets/css/phase7b66-public-drawer.css`: drawer kiri lebar min(320px, 85vw), overlay, active state, focus visible, reduced motion.

## Pemasangan

1. Backup folder `NGGUNUNG_V2_FASE7B_PREVIEW`.
2. Ekstrak ZIP ke folder sementara.
3. Salin `resources` dan `public` ke akar folder preview; replace hanya file yang sesuai.
4. Di Firefox, tekan Ctrl+0 lalu Ctrl+Shift+R.
5. Buka `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`.

## Pemeriksaan Firefox / XAMPP (belum dijalankan pada PC pengguna)

- 360 dan 390 px: menu kiri dengan latar peredup, penanda aktif, tidak overflow horizontal.
- 768 px: drawer kiri tetap bekerja; 1024 dan 1440 px: tab desktop tetap tampil, tanpa backdrop.
- Menu tertutup: tautan drawer tidak dapat di-Tab.
- Buka via tombol Menu: fokus berpindah ke X; Tab/Shift+Tab tetap berada di drawer.
- Escape, tombol X, klik backdrop: menutup dan fokus kembali ke Menu.
- Scroll belakang terkunci saat terbuka; scrollbar drawer dapat digunakan bila konten melebihi tinggi layar.
- Light/dark: kontras memadai; active, focus, hover jelas.
- Guest/User/Admin pada katalog publik; Admin/Staff workspace sidebar tidak berubah.
- Navigasi menu dan kembali dari dashboard melalui dropdown akun tetap berjalan.

## Keadaan UI

- Closed: drawer tersembunyi, inert, aria-hidden, backdrop hidden.
- Open: backdrop terlihat, drawer dapat dipakai, tombol X difokuskan.
- Active: satu link aria-current=page dan warna Moss.
- Keyboard: Escape, trap Tab, fokus kembali.
- Reduced motion: animasi drawer dimatikan.
- Loading/error: menu navigasi statis, tidak memerlukan request jaringan khusus. Bila navigasi tujuan gagal, penanganan error tetap milik aplikasi.

## Hasil yang benar-benar dicek di lingkungan pengerjaan

- PHP lint: PASS.
- JavaScript syntax via `node --check`: PASS.
- Struktur patch/ZIP: PASS.
- Browser lokal Firefox/XAMPP: PENDING.
- Pengujian click/keyboard/perangkat nyata: PENDING.
- Delivery Gate Anti-Slop keseluruhan: PENDING.

Tidak ada perubahan SQL, auth, inventaris, ataupun booking. Jangan menutup Fase 7B-6 sebelum pengujian fungsional pengguna.
