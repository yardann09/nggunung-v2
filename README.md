# Nggunung.id V2: Sewa Alat Camping, Siap Nanjak.

Aplikasi web reservasi peralatan camping berbahasa Indonesia. Pengunjung memeriksa ketersediaan alat
atau paket berdasarkan tanggal sewa lalu memesan. Staff memproses serah-terima, pengembalian, pembatalan,
dan perawatan alat. Admin mengelola katalog, akun internal, dan memantau laporan.

Proyek UAS mata kuliah **Pemrograman Web**, Pendidikan Teknik Informatika dan Komputer, FKIP Universitas Sebelas Maret.
Dikerjakan secara individu oleh **Yardan Raditya Laksana**.

| | |
|---|---|
| URL Web Live | https://nggunung.infinityfreeapp.com (otomatis diarahkan ke `/public/`) |
| Repository Git | https://github.com/yardann09/nggunung-v2 (branch yang dinilai: `main`) |
| Dokumentasi lengkap | [`docs/DOKUMENTASI.md`](docs/DOKUMENTASI.md) (versi PDF: `docs/DOKUMENTASI.pdf`) |
| Hasil pengujian | [`docs/CATATAN_FINAL_UAS.md`](docs/CATATAN_FINAL_UAS.md), bagian 5 dan 6 |

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@demo.test` | `Admin#2026` |
| Staff | `staff@demo.test` | `Staff#2026` |
| User | `user@demo.test` | `User#2026` |

Akun dibuat oleh `tools/set-demo-accounts.php`. Pembayaran di aplikasi ini hanya **simulasi**; tidak ada uang yang ditransfer.

Web berjalan 24 jam. Hanya tombol Staff **catat pengambilan** dan **terima pengembalian** yang aktif pada jam operasional
08.00–17.00 WIB. Contoh alur serah-terima lengkap: booking `NGG-20261207-0004` dan `NGG-20261207-0005` (login Staff/Admin).
Rincian ada di [`docs/DOKUMENTASI.md`](docs/DOKUMENTASI.md#catatan-untuk-penilai).

## Fitur utama

**Pengunjung dan User**
- Katalog alat satuan dan paket camping, filter kategori, cek stok per rentang tanggal tanpa login
- Checkout dengan penahanan stok 30 menit, kode booking `NGG-YYYYMMDD-####`, pembayaran simulasi
- Riwayat sewa, status booking, kartu pengambilan, pengajuan pembatalan, cek booking dengan kode + email
- Ubah data pribadi dan kata sandi, tema terang/gelap, informasi kondisi alat saat pengembalian

**Staff**
- Dashboard operasional harian, serah-terima pengambilan dan pengembalian (jam operasional 08.00–17.00 WIB)
- Pencatatan unit rusak/hilang, perawatan alat, kewajiban penggantian, peninjauan pembatalan
- Kelola inventaris, paket, kategori, dan artikel panduan

**Admin**
- Dashboard dengan grafik tren penyewaan (7 hari / 30 hari / 12 bulan) dan tingkat pemakaian stok
- Kelola akun User/Staff/Admin, catatan tindakan petugas (audit) dengan filter jenis dan petugas

## Teknologi

| Lapisan | Pilihan |
|---|---|
| Backend | PHP 8 native dengan pola MVC sederhana (front controller `public/index.php`, Router, Controller, Model, View) |
| Database | MariaDB/MySQL lewat PDO (prepared statement, transaksi, `SELECT … FOR UPDATE` untuk mencegah overselling) |
| Frontend | HTML dari view PHP, Tailwind CSS v4 (hasil build) + CSS kustom, JavaScript vanilla tanpa library |
| Keamanan | CSRF token, role guard, password hashing bawaan PHP, pembatasan percobaan login, Content Security Policy, `.htaccess` yang menutup folder non-publik |
| Lingkungan | XAMPP (lokal), InfinityFree (hosting) |

## Struktur folder

```
app/
  Controllers/   alur request per fitur (katalog, checkout, operasional, akun, audit, ...)
  Models/        akses data dan aturan bisnis bertransaksi (stok, booking, perawatan, ...)
  Services/      validasi dan helper tampilan tanpa akses database
  Core/          Router, View, Database, Csrf
  Middleware/    Guards (cek login dan peran)
config/          konfigurasi aplikasi dan koneksi database (database.local.php tidak masuk Git)
database/        migrasi SQL dan catatan skema (lihat database/README.md)
public/          satu-satunya folder yang bisa diakses dari web: index.php, CSS, JS, gambar
resources/views/ template halaman publik, user, staff, admin, dan layout
tests/           tes unit, kontrak, dan integrasi (PHP CLI)
tools/           skrip CLI: penyelaras skema, akun demo, isi katalog, kedaluwarsa booking
docs/            dokumentasi UAS, perancangan (analisis kebutuhan, DESIGN.md), riwayat fase
```

## Menjalankan di komputer sendiri (XAMPP)

1. Salin folder proyek ke `C:\xampp\htdocs\NGGUNUNG_V2_FINAL`.
2. Buat database dan tabel sesuai [`database/README.md`](database/README.md), atau impor file export database.
3. Bila memakai kredensial selain `root` tanpa kata sandi, salin `config/database.local.example.php` menjadi
   `config/database.local.php` lalu isi host, nama database, username, dan password.
4. Jalankan dari folder proyek:
   ```powershell
   C:\xampp\php\php.exe tools\upgrade-clean-db.php --check
   C:\xampp\php\php.exe tools\set-demo-accounts.php --apply
   C:\xampp\php\php.exe tools\seed-katalog.php --apply
   ```
5. Buka `http://localhost/NGGUNUNG_V2_FINAL/public/` (sesuaikan port Apache bila bukan 80).

Langkah deploy ke hosting ada di [`docs/DOKUMENTASI.md`](docs/DOKUMENTASI.md), bagian Deployment.

## Pengujian

```bash
php tests/<nama-tes>-unit.php        # tes unit dan kontrak tidak butuh database
```

Hasil uji di XAMPP (7–8 Desember 2026): 16 dari 16 butir checklist QA lulus. Rinciannya ada di
[`docs/CATATAN_FINAL_UAS.md`](docs/CATATAN_FINAL_UAS.md).
