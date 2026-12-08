# Nggunung.id V2  -  Fase 7B-6

**Redesign Ruang Kerja Staff & Admin  -  Patch UI untuk preview XAMPP**

Tanggal penyusunan: 6 Desember 2026. Mode: Anti-Slop DURING (session override); hanya core `antislop.md` yang digunakan sebagai materi referensi. ENERGY 2 / RHYTHM 2 / MOTION 1.

## Tujuan dan batasan

Patch menuntaskan implementasi antarmuka dan navigasi internal Staff/Admin pada **salinan preview**. Backend MVC, model PDO, skema MySQL/MariaDB, validasi stok, pembayaran simulasi, alur pembatalan, dan aturan reservasi tidak diubah.

**Status penerimaan:** implementasi source dan QA offline selesai; pengujian role dan transaksi di Firefox/XAMPP pengguna **masih PENDING**. Delivery Gate lengkap **belum PASS**. Jangan menggabungkan patch ini ke V1 atau produksi tanpa verifikasi manual.

## Yang berubah

1. Header internal ringkas: dashboard, booking, katalog publik, tema, dan akun. Navigasi lain dipusatkan di sidebar.
2. Sidebar bersama Staff/Admin. Admin mendapat akses Akun, Audit, area Staff dan grafik pada dashboard; Staff tidak mendapat menu manajemen akun.
3. Dashboard Staff fokus tugas: booking terbaru, pembatalan, tindakan serah-terima, pemeriksaan perawatan, inventaris, kategori, artikel.
4. Dashboard Admin fokus manajemen: empat metrik berbasis database, tren 7 hari, alokasi inventaris, aktivitas, pengelolaan akun, audit.
5. Semua halaman internal yang telah ada memakai kerangka sidebar dan container bersama, tanpa mengubah endpoint CRUD.
6. Menu mobile memiliki Escape, fokus kembali, klik backdrop, `aria-expanded`, dan `inert` ketika tertutup.
7. Script menu publik (`app.js`) dijaga agar tidak error pada workspace tanpa `#menu-toggle`.
8. Pesan antarmuka operasional yang masih menyebut fitur lama "belum ada" diperbarui agar sesuai route yang kini tersedia.
9. Unit test menu lama menyesuaikan query string versi aset agar memeriksa keberadaan CSS/JS, bukan nomor versi tetap.

## Instalasi aman

**Prasyarat:** preview Fase 7B-5 plus patch navbar User sudah terpasang dan berfungsi.

1. Backup lengkap `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW`, misalnya salin menjadi `NGGUNUNG_V2_FASE7B_BACKUP_SEBELUM_7B6`. Jangan menyentuh folder `alat-camping` V1.
2. Ekstrak ZIP patch ke folder sementara, jangan langsung ke XAMPP.
3. Periksa bahwa ZIP hanya berisi `resources/`, `public/`, `tests/`, dan README. **Tidak ada `.env`, dump database, atau migrasi.**
4. Salin folder `resources/`, `public/`, dan `tests/` ke folder preview, pertahankan struktur path dan pilih Replace **hanya pada file yang tercantum**.
5. Jalankan Apache dan MySQL seperti sebelumnya. Database yang boleh digunakan tetap `nggunung_v2_http_test`.
6. Firefox: `Ctrl + 0` agar zoom 100%, lalu `Ctrl + Shift + R` untuk menghindari CSS/JS cache.
7. Bila ada kesalahan, pulihkan file yang terdaftar pada manifest dari backup; jangan me-restore database utama karena patch ini tidak mengubah database.

## URL pemeriksaan

- Staff: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=staff-dashboard`
- Admin: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=admin-dashboard`
- Booking: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=operasional`
- Pembatalan: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=pembatalan-antrean`
- Inventaris: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=inventaris`
- Perawatan: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=perawatan-kelola`
- Artikel: `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=artikel-kelola`
- Akun (Admin): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=akun-kelola`
- Audit (Admin): `http://localhost:8080/NGGUNUNG_V2_FASE7B_PREVIEW/public/index.php?r=audit-aktivitas`

Untuk Staff, login harus memakai role Staff. Admin bisa mengakses area Staff, tetapi Staff **tidak boleh** membuka route Admin. Guest/User harus ditolak oleh server sesuai policy yang sudah tersedia.

## Checklist manual penerimaan (wajib sebelum CLOSE)

| ID | Cara menguji | Harapan |
|---|---|---|
| ST-01 | Login Staff, buka dashboard di 1440 px | Statistik dan tabel berasal dari database aktif; menu Admin tidak tampil |
| ST-02 | Buka Booking, cari kode, buka detail transaksi | Form dan tindakan mengikuti status booking serta izin |
| ST-03 | Buka Pembatalan dan Perawatan | Tabel/empty state sesuai data, aksi meminta konfirmasi dan token CSRF |
| ST-04 | Klik Inventaris, Kategori, Artikel | Semua tautan menuju modul yang sesuai tanpa 404 atau menu kosong |
| AD-01 | Login Admin, buka dashboard | Grafik tujuh hari dan inventaris sesuai data; tidak ada angka ilustratif |
| AD-02 | Buka Akun, Audit, Area Staff | Bekerja sesuai role, tidak kehilangan konteks navigasi |
| SEC-01 | Akses `akun-kelola`, `admin-dashboard` sebagai Staff | Ditolak server-side, bukan sekadar menu disembunyikan |
| NAV-01 | Di 360/390/768/1024, buka menu ruang kerja | Sidebar tampil, bisa ditutup tombol X, klik luar, Escape; fokus kembali |
| NAV-02 | Light/Dark, reload, Tab/Enter/Shift+Tab | Kedua tema terbaca, fokus terlihat, keyboard berfungsi |
| REG-01 | Uji ulang Beranda, Katalog, Detail, Checkout User | Alur 7B-3 sampai 7B-5 tidak rusak |
| ERR-01 | Uji koneksi DB tidak tersedia secara terkendali | Dashboard menampilkan alert error, bukan statistik buatan |

Dilarang menjalankan uji tulis ke database utama. Untuk uji transaksi gunakan database HTTP Test saja.

## Pemeriksaan yang telah benar-benar dijalankan

- PHP lint pada seluruh file PHP yang berubah: PASS.
- Pemeriksaan source route sidebar: 10/10 target dari konfigurasi dinamis punya route GET dalam `public/index.php`.
- Dashboard render: 2 role × 3 kondisi (data uji, kosong, error) × 5 breakpoint (360, 390, 768, 1024, 1440) = **30/30 PASS**, 0 horizontal overflow dan 0 page error JavaScript.
- Delapan modul internal (operasional, pembatalan, inventaris, kategori, artikel, perawatan, akun, audit) × 5 breakpoint = **40/40 PASS**, 0 horizontal overflow dan 0 page error JavaScript, menggunakan fixture kosong.
- Uji interaksi drawer mobile: buka, fokus ke tombol tutup, Escape, kembali ke tombol menu = PASS (pratinjau Chromium).
- Toggle tema pada Dashboard Staff/Admin = PASS pada pratinjau. Dropdown akun Staff/Admin diuji membuka, menutup dengan Escape, serta mengembalikan fokus pada 390 dan 1440 px (4/4 PASS). Perubahan tema untuk setiap formulir internal belum diperiksa menyeluruh.
- Kontras pasangan token utama dihitung: Forest/cream 11.53:1; muted sidebar/forest 7.48:1; accent Trail/cream 5.35:1; muted gelap/surface gelap 8.63:1. Ini **bukan** audit kontras semua elemen.
- Skrip unit/kontrak non-DB pilihan: **16/17 exit PASS**. Satu skrip Fase 4B tidak dapat lulus karena referensinya `tools/expire-unpaid-phase4b.php` memang tidak tersedia dalam arsip sumber sebelumnya; tidak disisipkan file pengganti rekaan.
- File QA berisi nama/angka fixture hanya untuk pengujian screenshot offline, bukan isi database dan tidak ditampilkan oleh aplikasi produksi.

## Delivery Gate Anti-Slop (status terpisah)

| Aturan | Status | Bukti atau keterbatasan |
|---|---|---|
| R-02 / R-17 / R-18 / R-38 | PASS cakupan file baru | Tidak ada em dash dalam teks baru, statistik UI berasal dari `OperationsDashboard`, tanpa testimoni atau angka rekaan |
| R-03 | PASS pratinjau | 70/70 layout tanpa scroll horizontal |
| R-23 / R-24 | PASS cakupan baru | Aset brand lama digunakan ulang; seluruh target sidebar memiliki route nyata |
| R-25 | PASS sebagian | Kontras token utama dihitung, belum audit semua komponen dan state di Firefox |
| R-26 / R-32 | PASS sebagian | Navigasi drawer, Escape, fokus, tema diuji; seluruh form CRUD belum diklik end-to-end |
| R-27 / R-34 | PASS sebagian | Empty/error dashboard dan kedua tema dirender; state loading/form lain butuh uji manual |
| R-35 / R-39 / R-40 | PENDING | Uji nyata Firefox/XAMPP, seluruh kontrol dan asesmen aksesibilitas/performa belum selesai |
| Delivery Gate keseluruhan | **PENDING** | Tidak boleh diklaim lolos rilis sampai checklist manual selesai |

## Keputusan desain dan status UI

- Sidebar Forest Green: identitas kerja, selalu terlihat pada desktop dan menjadi drawer mobile agar tabel punya ruang.
- Judul Lora + teks DM Sans: judul membantu orientasi, tabel/form memprioritaskan keterbacaan.
- KPI 30 hari Staff/Admin berbeda prioritas; tidak menambah metrik di luar model yang ada.
- Accent Trail hanya untuk prioritas, bagian aktif, dan link tindakan.
- Loading: navigasi full-page memakai respons browser; tidak ada data asynchronous yang memerlukan spinner palsu.
- Empty: tabel dan grafik menunjukkan kondisi kosong dari data sumber.
- Error: gagal query menampilkan alert dan jalur reload; HTTP status 503 dari controller.
- Success: modul CRUD mempertahankan pesan flash yang sudah ada.
- Disabled: aksi mengikuti hak akses/status server; styling tombol native tetap berlaku.
- Keyboard: fokus terlihat, drawer memiliki ESC/backdrop/return focus, form native tetap keyboard-accessible.
- Breakpoint **yang benar-benar diuji pratinjau**: 360, 390, 768, 1024, 1440 px. Firefox/XAMPP pengguna belum diuji.

## Rollback

Pulihkan file yang ada di manifest ZIP dari backup preview. Jangan mengubah database karena patch ini tidak memerlukan skema baru. Sesudah rollback tekan `Ctrl+Shift+R`.
