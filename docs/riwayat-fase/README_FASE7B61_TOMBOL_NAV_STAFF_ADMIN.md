# Nggunung.id V2 · Fase 7B-6.1

**Patch konsistensi tombol kembali pada ruang kerja Staff dan Admin**  
Tanggal: 6 Desember 2026  
Desain: Mountain Editorial, Forest Green & Cream, Lora + DM Sans  
Mode Anti-Slop: **DURING** (session override), memakai core referensi `antislop.md` saja; tidak mengklaim skill tambahan telah dipasang.

## Temuan dari screenshot Firefox

- Dashboard Staff desktop dan Dashboard Admin desktop/mobile sudah memakai hierarki serta sidebar yang konsisten pada area yang terlihat.
- Halaman **Antrean serah-terima** masih menampilkan `← Dashboard Staff` sebagai teks bergaris bawah, sementara `Antrean pembatalan` sudah terlihat sebagai tombol.
- Tautan kembali setara pada halaman **Manajemen Akun Admin**, Audit, Inventaris, Kategori, Artikel, Pembatalan, dan Perawatan juga memakai gaya yang tidak konsisten.
- Kelemahan tersebut bersifat **visual/navigasi**, bukan bukti kegagalan backend, hak akses, atau data transaksi.

## Design Read

- Jenis: halaman operasional internal, layar daftar dan formulir Staff/Admin.
- Audiens: Staff dan Admin Nggunung.id.
- Visual language: Mountain Editorial yang fungsional; tindakan kembali menggunakan tombol **sekunder outline**. Tombol aksi utama dan statistik tidak diubah.
- Dials: **ENERGY 2 / RHYTHM 2 / MOTION 1**.

## Perubahan patch

1. Memakai kelas `f7w-back-button` pada tautan kembali di **13 view** Staff/Admin. Anchor `href` yang sudah ada dipertahankan, termasuk pembeda role Staff dan Admin.
2. **Antrean serah-terima**: navigasi Dashboard dan Antrean pembatalan digabung dalam satu baris yang otomatis membungkus di layar kecil. Urutan kembali lalu pindah antrean.
3. **Perawatan, Inventaris, dan Artikel**: label kembali ke dashboard menjadi spesifik mengikuti role (`Dashboard Staff` atau `Dashboard Admin`).
4. CSS hanya aktif dalam `.is-f7w` (ruang kerja internal); tidak mengubah desain Beranda, Katalog, Detail, Checkout, atau User.
5. Ukuran minimum tombol 44 px, border & warna dari token tema, hover, focus visible, text wrapping, dan `prefers-reduced-motion`.
6. Versi query stylesheet workspace dinaikkan dari `7b6-1` ke `7b6-2` agar browser mengambil CSS revisi.

Tidak ada perubahan controller, route, database, query statistik, stok, CSRF, pembayaran, atau perizinan.

## Cara memasang di Windows XAMPP

Folder sasaran **hanya**:

`C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\`

1. Backup folder preview sebelum menyalin patch.
2. Ekstrak ZIP ke folder sementara di Desktop/Downloads.
3. Salin folder `resources/` dan `public/` dari patch ke folder preview, **pertahankan struktur foldernya**. Pilih Replace hanya untuk berkas yang sesuai manifest.
4. **Jangan** mengubah `alat-camping` V1, folder HTTP Test asal, konfigurasi database, atau database utama.
5. Jalankan Apache dan MySQL seperti biasa; login Staff atau Admin dari database `nggunung_v2_http_test`.
6. Tekan `Ctrl + 0` (zoom 100%), kemudian `Ctrl + Shift + R` (muat ulang CSS).

**URL pengujian:**

- Staff dashboard: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=staff-dashboard`
- Booking/serah-terima: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=operasional`
- Pembatalan: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=pembatalan-antrean`
- Admin dashboard: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=admin-dashboard`
- Manajemen akun (Admin): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=akun-kelola`
- Audit (Admin): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=audit-aktivitas`

## QA yang dijalankan di lingkungan terisolasi

| Pemeriksaan | Hasil |
|---|---|
| PHP lint untuk semua template dan layout yang diubah | PASS |
| Render 8 modul × 5 breakpoint (360,390,768,1024,1440) | **40/40 PASS** |
| Tombol kembali memiliki border, min-height >=44px, tidak berupa link underline | **40/40 PASS** |
| Horizontal overflow pada 40 render | Tidak ditemukan |
| JavaScript page error pada pratinjau | Tidak ditemukan |
| Fokus keyboard pada tombol kembali | PASS (outline 3px) |
| Warna light dan dark untuk tombol kembali | PASS pratinjau |
| Unit/contract Fase 7B-6 | **28/28 PASS** |
| Kontrak menu akun | **9/9 PASS** |
| Pengujian klik nyata di Firefox/XAMPP milik pengguna | **PENDING** |
| Pengujian seluruh transaksi & role end-to-end | **PENDING** |
| Delivery Gate Anti-Slop keseluruhan | **PENDING**, tidak diklaim otomatis |

**Lingkup render QA:** fixtures kosong yang sudah disediakan, bukan database aktif. Hasil ini tidak membuktikan data transaksi atau semua operasi CRUD.

## Checklist penerimaan manual

| ID | Tindakan | Hasil yang diharapkan |
|---|---|---|
| NAV-03 | Staff → Booking & serah-terima pada 1440 px | `← Dashboard Staff` dan `Antrean pembatalan` sama-sama tampil sebagai tombol, sejajar |
| NAV-04 | Staff → Booking & serah-terima pada 390 px | Kedua tombol terpisah, boleh bertumpuk, tidak melebihi lebar layar |
| NAV-05 | Klik `← Dashboard Staff` | Kembali ke halaman Ringkasan Staff tanpa 404 |
| NAV-06 | Admin → Akun internal; Audit; Booking | Setiap link kembali tampil sebagai tombol, arah ke dashboard sesuai role |
| NAV-07 | Tab/Shift+Tab/Enter | Fokus terlihat, tombol dapat diakses dan navigasi berfungsi |
| NAV-08 | Light/dark, 360 dan 390 px | Tombol kontras, dapat disentuh, tidak menghalangi konten |
| NAV-09 | User biasa mencoba route Admin | Tetap ditolak server-side; patch tidak mengubah ACL |

## Loading, empty, error, success, disabled

- **Loading:** navigasi memakai full-page request browser; tidak ada spinner palsu.
- **Empty/error:** empty state modul dan error database tetap seperti versi sebelumnya; patch tidak menyentuh pengambilan data.
- **Success:** pesan flash CRUD yang sudah ada tidak diubah.
- **Disabled:** tombol kembali merupakan tautan GET untuk navigasi, bukan aksi yang perlu didisabled; tombol mutasi tetap mengikuti aturan server dan state lama.
- **Keyboard:** tautan HTML tetap navigasi dengan Tab/Enter; fokus 3px dan penanganan sidebar Escape dari patch sebelumnya tidak diubah.

## Rollback

Kembalikan file yang dicantumkan pada manifest patch dari backup preview, lalu hard-refresh Firefox. Tidak ada perubahan basis data yang perlu di-rollback.
