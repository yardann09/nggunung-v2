# Nggunung.id V2 — Paket Final untuk UAS Pemrograman Web

Paket ini menggabungkan **seluruh hasil folder preview (sampai Fase 7B-6.16)** ke versi **clean** yang memakai database `nggunung_v2_clean` (database berisi akun demo dan artikel). Folder preview dan database `nggunung_v2_http_test` tidak perlu diubah.

## 1. Apa saja yang berubah dibanding zip preview

| Bagian | Perubahan |
|---|---|
| `config/database.php` | Database default sekarang `nggunung_v2_clean` |
| `app/Core/Database.php` | Penjaga database mengizinkan **dua database V2 saja**: `nggunung_v2_clean` dan `nggunung_v2_http_test`. V1 dan database lain tetap ditolak |
| `tools/expire-unpaid-phase4b.php` | Penjaga database sama seperti di atas, jadi bisa dipakai di DB clean |
| `tools/upgrade-clean-db.php` | **Baru.** Menyelaraskan struktur DB clean dengan kode final. Bisa dijalankan berulang kali dengan aman |
| `database/migrations/007_...sql` | `DROP CHECK` diganti `DROP CONSTRAINT` (lihat temuan di bawah) |
| 3 file tes | Disesuaikan dengan keputusan desain 7B-6.13 (kontrol tema) dan format kode CLI 7B-6.16 |
| README fase lama | Dipindah ke `docs/riwayat-fase/` supaya root folder rapi. File `index.php.bak-*` dihapus |

Tidak ada perubahan pada controller, model, view, CSS, JS, aturan stok, atau alur pembayaran.

## 2. Temuan penting: migrasi 007 gagal sebagian di MariaDB (XAMPP)

File `007_phase7b614_damage_loss.sql` versi lama memakai `ALTER TABLE ... DROP CHECK`. Perintah itu **tidak dikenal MariaDB**. Aku mengujinya di MariaDB: dua kolom `missing_units` berhasil ditambah, tetapi constraint lama `returned_units >= 1` **tetap aktif**.

Akibatnya, pengembalian yang **seluruh unitnya hilang** (misalnya qty 1, hilang 1) akan ditolak database, dan halaman memunculkan pesan gagal. Skenario QA 7B-6.14 nomor 2 akan FAIL.

Kalau dulu kamu menjalankan file 007 lama di `nggunung_v2_http_test`, kemungkinan besar DB test-mu juga mengalami ini. `tools/upgrade-clean-db.php` mendeteksi dan memperbaikinya secara otomatis.

## 3. Melanjutkan pengujian 7B-6.16 (posisi screenshot no. 3)

Hasil query di screenshot: **1 alokasi aktif, 1 unit** pada inventory #1 untuk tanggal 10 Desember. Jika `NGG-20261206-0001` sudah `cancelled/unpaid`, `released_at`-nya terisi, dan event `booking_expired` muncul tepat satu kali, maka 1 unit itu berasal dari booking lain yang masih aktif. **Langkah ini PASS.**

Sisa langkah di README 7B-6.16:

- **Langkah 5:** jalankan `tools\expire-unpaid-phase4b.php check` lagi. Hasil yang diharapkan: `Kedaluwarsa dan masih pending/unpaid: 0`. Kalau masih ada, jalankan `run 50` sekali lagi.
- **Langkah 6:** buka Katalog → pilih tanggal 10 Desember → buka detail produk inventory #1. Angka stok tersedia harus sama dengan `total_units − maintenance_units − 1` (1 = hasil query di screenshot).
- Task Scheduler Windows bersifat **opsional**. Untuk demo UAS cukup ditunjukkan bahwa membuka Katalog/Produk/Checkout memproses booking yang kedaluwarsa.

## 4. Cara memasang ke versi clean (Windows XAMPP)

Ganti `NAMA_FOLDER_CLEAN` dengan nama folder versi clean milikmu di `C:\xampp\htdocs\` (folder yang isinya sama dengan zip `Nggunung_UI_UX`).

1. **Backup database:** phpMyAdmin → pilih `nggunung_v2_clean` → Export → Go. Simpan file `.sql`-nya.
2. **Backup folder:** ganti nama `C:\xampp\htdocs\NAMA_FOLDER_CLEAN` menjadi `NAMA_FOLDER_CLEAN_BACKUP`.
3. Ekstrak zip ini, lalu salin isi folder `NGGUNUNG_V2_FINAL` ke `C:\xampp\htdocs\NAMA_FOLDER_CLEAN` (nama folder sama seperti semula, jadi URL tidak berubah).
4. **Kalau** di folder backup ada `config\database.local.php`, salin file itu ke `config\` di folder baru. File ini sengaja tidak ikut di zip.
5. Nyalakan Apache dan MySQL di XAMPP, lalu buka PowerShell di VS Code:

```powershell
cd "C:\xampp\htdocs\NAMA_FOLDER_CLEAN"
C:\xampp\php\php.exe tools\upgrade-clean-db.php --check
```

6. Baca hasilnya. Baris `[OK]` berarti bagian itu sudah sesuai. Bagian `Perlu N langkah` adalah yang akan dikerjakan. Kalau keluar `ERROR`, **berhenti** dan kirim screenshot hasilnya ke aku.
7. Kalau sudah backup (langkah 1), jalankan:

```powershell
C:\xampp\php\php.exe tools\upgrade-clean-db.php --apply
C:\xampp\php\php.exe tools\upgrade-clean-db.php --check
C:\xampp\php\php.exe tools\expire-unpaid-phase4b.php check
```

   `--check` yang kedua harus menampilkan `SELESAI: skema sudah sesuai kode final. Tidak ada perubahan.`

8. Firefox: buka `http://localhost:8080/NAMA_FOLDER_CLEAN/public/index.php?r=beranda`, tekan `Ctrl + 0` lalu `Ctrl + Shift + R`.

**(Opsional) memperbaiki DB test juga:** buat `config\database.local.php` berisi `<?php return ['database' => 'nggunung_v2_http_test'];`, jalankan langkah 5–7, lalu **hapus file itu lagi** supaya aplikasi kembali memakai DB clean.

### Rollback

Hapus folder baru, kembalikan nama folder `_BACKUP`, lalu import file `.sql` dari langkah 1 jika `--apply` sudah dijalankan. Perubahan `--apply` hanya menambah kolom/tabel/constraint, tidak menghapus data.

## 5. Checklist QA sebelum demo UAS

Diuji di laptop pengguna: Windows + XAMPP (MariaDB 10.4.32), database `nggunung_v2_clean`, akun demo, **7–8 Desember 2026**.

**Ringkasan:** 16 dari 16 butir PASS. Tidak ada FAIL.

| ID | Langkah | Yang diharapkan | Hasil |
|---|---|---|---|
| DB-01 | phpMyAdmin: `SELECT COUNT(*) FROM articles WHERE status='published';` | Minimal 3 | PASS (7 Des) |
| AC-01 | Buka produk yang stoknya 0 | Produk tetap tampil, tombol pesan nonaktif | PASS (7 Des) |
| AC-02 | Pilih tanggal valid, qty ≤ stok, lanjut checkout | Halaman checkout tampil, booking pending dibuat | PASS (7 Des) |
| AC-03 | Ubah qty di URL checkout melebihi sisa stok | Ditolak dengan pesan jelas, tidak ada booking baru | PASS (7 Des) |
| AC-04 | Dua browser (Firefox + Chrome/private), stok sisa 1, klik buat booking hampir bersamaan | Hanya satu yang berhasil | PASS (7 Des) |
| AC-05 | Booking pending, ubah `payment_expires_at` ke masa lalu di phpMyAdmin, buka Katalog | Status `cancelled`, stok kembali | PASS (7 Des) |
| AC-06 | Cek Booking: kode benar, email salah | Detail booking tidak tampil | PASS (7 Des) |
| AC-07 | Login User, buka `?r=admin-dashboard` dan `?r=staff-dashboard` | Ditolak | PASS (7 Des) |
| AC-08 | Booking confirmed → ajukan pembatalan | Status `cancellation_pending`, belum final | PASS (7 Des) |
| AC-09 | Ponsel/DevTools 390 px, navigasi pakai Tab/Enter/Escape | Menu berfungsi, fokus terlihat | PASS, dicek manual (7 Des) |
| AC-10 | Dashboard Admin dengan data kosong (opsional) | Empty state jujur, tanpa angka karangan | PASS (7 Des) |
| AC-11 | Ganti tema gelap, reload, pindah halaman | Tema tetap tersimpan dan terbaca | PASS (7 Des) |
| OPS-01 | Staff: pengambilan lalu pengembalian normal (jam 08.00–17.00 WIB, pada tanggal sewa) | Status `ongoing` lalu `completed` | PASS (8 Des): NGG-20261207-0004 Tenda Dome 4 Orang, berakhir Selesai · Lunas |
| OPS-02 | Staff: pengembalian dengan 1 unit **hilang** dari qty 1 | Tersimpan, unit masuk perawatan (ini yang dulu gagal karena 007) | PASS (8 Des): NGG-20261207-0005 Headlamp, tercatat "1 unit (1 hilang)" di Perawatan |
| REP-01 | Selesaikan perawatan unit hilang sebelum penggantian `received` | Ditolak; setelah `received` berhasil | PASS (8 Des): menyelesaikan perawatan Headlamp NGG-20261208-0001 sebelum ada pengganti ditolak dengan pesan "Unit hilang hanya boleh diselesaikan setelah pengganti diterima dan diperiksa". Pada NGG-20261207-0005, setelah `received`, perawatan selesai (`resolved`) |
| ADM-01 | Admin: buat akun Staff, nonaktifkan, lihat Audit | Berfungsi; Staff tidak bisa membuka menu ini | PASS (8 Des): akun "Staff Uji UAS" berhasil dibuat; Staff ditolak membuka `akun-kelola` dan `audit-aktivitas`; setelah dinonaktifkan, login ditolak; Audit mencatat "Menonaktifkan akun" oleh Admin Demo |

Catatan: pengambilan dan pengembalian dibatasi jam operasional (08.00–17.00 WIB). Untuk demo pada malam hari tombolnya memang nonaktif. Itu aturan bisnis, bukan bug.

## 6. Pengujian yang sudah kujalankan (bukan di XAMPP-mu)

Lingkungan: PHP 8.3 + MariaDB 10.11 di Linux. Database dibuat dari `001_existing_schema.sql` + 005 + 006, dengan data uji buatan (3 akun, 1 produk, 10 unit).

- PHP lint 138 file: **PASS**
- 21 file unit/contract test: **semua PASS** (termasuk 3 tes yang diperbaiki)
- `upgrade-clean-db.php`: diuji pada 3 kondisi DB (tanpa 007; dengan 002 lama tanpa 005/006; dengan 007 lama yang gagal sebagian). Semua berhasil, dan `--check` kedua selalu "Tidak ada perubahan": **PASS**
- Smoke test HTTP (server PHP + curl), **34/34 PASS**:
  - login dan role guard User/Staff/Admin
  - semua halaman Staff/Admin/User terbuka
  - CSRF salah ditolak tanpa membuat booking
  - checkout pending, format kode `NGG-YYYYMMDD-####`, stok tertahan
  - qty melebihi stok ditolak
  - expiry lewat sweep katalog: cancelled, alokasi dilepas, event hanya 1 kali
  - pembayaran simulasi menjadi confirmed/paid
  - cek booking dengan kontak salah tidak bocor
  - pembatalan menjadi `cancellation_pending`
  - constraint unit hilang
- Smoke test HTTP kedua, **34/34 PASS**: pengambilan dan pengembalian dengan waktu disimulasikan pada jam operasional, OPS-02, REP-01 (termasuk penolakan sebelum `received`), kontak, edit profil, ganti kata sandi, audit gabungan, dan kelola akun
- Pemindaian 56 halaman (desktop 1440 px dan HP 390 px, tema terang dan gelap): tanpa error JavaScript dan tanpa layout melebar
- Hal yang dulu tercatat "belum diuji" (XAMPP/MariaDB 10.4, data asli `nggunung_v2_clean`, dua browser bersamaan, serta pengambilan/pengembalian lewat UI) sudah diuji di laptop pengguna pada 7–8 Desember 2026. Hasilnya ada di bagian 5

## 7. Mengisi katalog (alat satuan + paket)

`tools/seed-katalog.php` membuat 6 kategori, 16 alat satuan, dan 3 paket camping lewat aturan InventoryManager aplikasi. Skrip juga mengganti nama kategori "Tenda dump" menjadi "Tenda" dan menyembunyikan produk coba "Handuk". Handuk diarsipkan, atau dijadikan draft kalau masih ada booking aktif.

```powershell
C:\xampp\php\php.exe tools\seed-katalog.php --check
C:\xampp\php\php.exe tools\seed-katalog.php --apply
```

Produk yang sudah ada tidak ditimpa, jadi skrip aman dijalankan berulang. Harga tenda mengacu pada tarif rental di Solo; harga alat lain adalah perkiraan pasaran. Ubah harga lewat menu Inventaris kalau perlu.

**Foto:** simpan sebagai `public/assets/images/products/<slug>.webp` (daftar nama file muncul di hasil `--check`), lalu jalankan `--apply` lagi. Produk tanpa foto tetap tampil dengan ilustrasi berlabel "Ilustrasi, bukan foto barang".

## 8. Patch audit UAS (fitur wajib yang dilengkapi)

Patch ini tidak mengubah struktur database, jadi tidak ada migrasi yang perlu dijalankan.

| Kriteria | Yang ditambahkan | Cara cek |
|---|---|---|
| Edit data pribadi | Form ubah nama/email/telepon + ganti kata sandi di halaman Profil | `?r=profil` (login User) |
| Kontak | Bagian Kontak di Beranda + footer; isi di `config/app.php` → `contact` | `?r=beranda#kontak` |
| Kerusakan/kehilangan → wajib ganti | Kartu "Kondisi saat pengembalian" di detail booking User + badge di Riwayat sewa | detail booking yang punya unit rusak/hilang |
| Catatan tindakan staff | Audit menggabungkan serah-terima, pengembalian, keputusan pembatalan, perubahan stok, perawatan, katalog, artikel, dan akun; filter jenis & petugas | `?r=audit-aktivitas` |
| Manajemen akun admin/staff/user | Buat akun Staff/Admin, ubah peran User/Staff/Admin, nonaktifkan; tidak bisa mengubah akun sendiri | `?r=akun-kelola` |
| Grafik per periode | Pilihan 7 hari / 30 hari / 12 bulan | `?r=admin-dashboard&periode=30h` |
| Tingkat pemakaian stok | Grafik % per alat selama periode; produk draft disembunyikan | Dashboard Admin |
| UI | Label status berbahasa Indonesia, katalog HP 2 kolom, tabel jadi kartu di HP, unggulan Beranda, tautan keputusan pembatalan dari detail booking Staff, favicon | — |

**Kontak:** sebelum presentasi, buka `config/app.php` dan isi `whatsapp`, `email`, `instagram`, `address`. Kalau datanya asli, ubah `is_demo` menjadi `false` supaya label "kontak demo" hilang.

## 9. Pembaruan tampilan setelah audit (7–8 Desember 2026)

| Patch | Isi |
|---|---|
| Tata letak + parallax hero | Tombol kembali di area kerja Staff/Admin dipindah ke bawah halaman, footer menempel di dasar layar, hero tidak terpotong, parallax ringan hanya di hero (DESIGN.md bagian 11) |
| Foto produk 1–3 | 19/19 produk memakai foto. Foto alat dari Pexels. Foto Headlamp dari Wikimedia Commons (Sevela.p, CC BY-SA 3.0), dengan kredit di halaman detail lewat `config/photo_credits.php` |
| Label gambar | Label "ilustrasi" di atas gambar suasana dihapus. Penjelasan sifat foto dan gambar ada di halaman Aturan sewa bagian `#foto` dan di keterangan halaman detail produk |
| Slider dan kartu paket | Beranda menampilkan 8 produk yang digeser manual (tanpa autoplay). Kartu paket berisi mozaik isi paket, jumlah alat, dan "Hemat Rp…/hari" yang dihitung dari harga komponen di database |
| Foto login/daftar | Ilustrasi vektor diganti foto suasana. Di HP foto tampil sebagai banner ringkas di atas form |

Setiap patch diuji di lingkungan uji: semua tes unit/contract PASS, dan pemindaian 56 halaman lolos tanpa error.
