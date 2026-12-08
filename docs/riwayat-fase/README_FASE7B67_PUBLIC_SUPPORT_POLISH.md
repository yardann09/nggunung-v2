# Nggunung.id V2 — Fase 7B-6.7 Public Navigation & Supporting Pages Polish

## Target
`C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` (setelah Fase 7B-6.6). Patch **incremental**, bukan full project. Backup folder preview terlebih dahulu. Jangan pasang pada V1 atau `alat-camping-http-test`.

## Design Read
- Halaman: navigasi mobile publik dan Panduan, detail artikel, Aturan Sewa.
- Audiens: Guest, User, Staff/Admin ketika menjelajahi halaman publik.
- Visual: Mountain Editorial / Forest Green & Cream, Lora + DM Sans; tidak mengubah identitas brand.
- ENERGY 2 / RHYTHM 2 / MOTION 1. Anti-Slop DURING hanya session override; core referensi proyek, tidak mengklaim skill tambahan terpasang.

## File patch
- `resources/views/layouts/public.php`: identitas kecil di akhir drawer dan pemuatan stylesheet support pages.
- `public/assets/css/phase7b66-public-drawer.css`: footer drawer yang bertahan di bawah pada layar tinggi, dapat digulir pada layar pendek. 5 menu & kontrol tidak berubah.
- `public/assets/css/phase7b67-public-pages.css`: tombol kembali, empty state, responsive, focus dan tema.
- `resources/views/public/articles.php`: heading editorial, tombol kembali, empty state dengan ilustrasi SVG sederhana berupa ikon buku, CTA Katalog. Artikel tetap bersumber database; tidak dibuat contoh palsu.
- `resources/views/public/article-detail.php`: tombol kembali ke semua panduan.
- `resources/views/public/rules.php`: tombol kembali ke Beranda.

## Cara memasang
1. Pastikan patch Fase 7B-6.6 sudah terpasang dan buat backup folder preview.
2. Ekstrak ZIP ini ke folder sementara.
3. Salin `resources` dan `public` hasil ekstrak ke root proyek preview, hanya replace file yang tercantum di atas.
4. Jangan mengubah database, `config`, `.env`, atau folder V1.
5. Firefox: `Ctrl+0` lalu `Ctrl+Shift+R` agar cache stylesheet terbarui.

## URL pengujian
- `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=artikel`
- `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=aturan-sewa`
- `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=katalog`
- `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=beranda`

## Manual QA / acceptance criteria
- 360/390: buka Menu dari halaman publik; drawer kiri tidak overflow, footer terlihat saat ke bawah. Jika tinggi viewport pendek, drawer dapat discroll dan tombol X tetap dapat dijangkau dengan menggulir.
- Menu tutup: tautan tersembunyi tidak dapat menerima fokus Tab. Saat buka: fokus berpindah ke X; Escape / backdrop menutup dan mengembalikan fokus.
- 768: drawer tetap mobile; 1024/1440: navbar publik desktop tetap sama, footer drawer tidak muncul.
- Panduan kosong: tombol outline Kembali ke Beranda bekerja; simbol buku bukan foto stok; CTA Jelajahi Perlengkapan membuka katalog. Tidak ada data artikel rekaan.
- Panduan terisi: card list bersumber database, setiap link menuju detail artikel.
- Detail Artikel: tombol Semua panduan berfungsi. Aturan Sewa: tombol Kembali ke Beranda berfungsi.
- Light/dark: teks & tombol terbaca, focus-visible jelas; keyboard Tab/Enter/Escape; reduced motion pada drawer.
- Loading/error: navigasi statis tidak mempunyai loading tersendiri; jika route tujuan gagal, gunakan tampilan error aplikasi yang sudah ada. Empty state hanya muncul ketika `$articles` kosong.
- Success: navigasi menuju URL yang valid; disabled tidak relevan untuk tautan navigasi statis.
- Pastikan alur checkout, booking, Staff/Admin, dan navbar desktop tidak berubah.

## Hasil yang dijalankan pada lingkungan pembuatan
- `php -l` untuk seluruh template patch: PASS (4/4).
- Parsing CSS (tinycss2) 2 file: PASS.
- Render PHP CLI Panduan dengan `$articles=[]`: PASS untuk konten inti.
- Struktur file & ZIP checksum: PASS.
- Firefox/XAMPP, lintas breakpoint browser, interaksi keyboard real, dark theme visual, dan regresi database: **BELUM DIUJI**.
- Delivery Gate Anti-Slop keseluruhan: **PENDING** (bukan otomatis ditegakkan oleh ChatGPT Web).

Patch tidak memuat data simulasi dan tidak mengubah skema SQL/otorisasi.
