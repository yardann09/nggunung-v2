# Nggunung.id V2 — Fase 7B-6.15 Audit Akhir Staff/Admin

## Ruang lingkup dan Design Read
Jenis: audit fungsi halaman operasional Staff/Admin, bukan redesign. Audiens: pengembang/penguji individu. Visual language tetap Outdoor Editorial / Refined Outdoor dengan Forest Green + Cream, Lora + DM Sans; ENERGY 2 / RHYTHM 2 / MOTION 1. Tidak mengubah tata letak, tema, atau informasi inventaris.

## Temuan penting — keamanan stok
Pada source patch 7B-6.14, penyelesaian perawatan menolak replacement `requested`, tetapi untuk `missing_units > 0` belum wajib memastikan replacement `received`. Artinya status `cancelled` atau replacement belum dibuat berpotensi membuka blokir unit hilang lewat aksi resolve dengan checklist dan catatan. Patch 7B-6.15 menutup kondisi ini pada server-side di `MaintenanceManager::resolve()`, bukan hanya pada UI. Tidak mengubah data DB dan tidak mengubah alur `requested -> received -> resolved` yang sudah diuji.

## Pemasangan aman
1. Backup folder `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` dan database `nggunung_v2_http_test` sebelum perubahan.
2. Pastikan Fase 7B-6.14 sudah dipasang. Bandingkan file lokal `app/Models/MaintenanceManager.php` dengan file patch. Jika setelah 7B-6.14 sudah ada perubahan manual pada file tersebut, jangan overwrite; merge blok `assertReplacementReady` dan kueri status replacement dengan hati-hati.
3. Salin **hanya** `app/Models/MaintenanceManager.php` dari ZIP ke lokasi sama pada folder preview V2. Jangan ubah folder V1, DB, atau berkas lainnya.
4. Salin opsional `tests/phase7b615-security-regression.php` untuk menjalankan tes dari terminal VS Code.
5. Dari PowerShell: `cd "C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW"`; `C:\xampp\php\php.exe -l app\Models\MaintenanceManager.php`; `C:\xampp\php\php.exe tests\phase7b615-security-regression.php`.

## Checklist audit fungsional — lakukan pada data uji, bukan data produksi
- **ACC-01** Guest/User akses `?r=admin-dashboard`, `?r=akun-kelola`, `?r=audit-aktivitas`: 403/redirect sesuai sesi; akun Staff juga tidak boleh akses Admin.
- **ACC-02** User/Guest POST ke aksi Staff/Admin (bukan hanya menu yang disembunyikan): ditolak. Gunakan DevTools pada lingkungan tes; jangan memodifikasi catatan nyata.
- **SEC-01** POST mutasi tanpa token CSRF atau token salah: ditolak tanpa perubahan DB.
- **SEC-02** Login/logout, session regeneration, batas percobaan login dan perlindungan data pemesan: cek dengan akun uji; hindari menyertakan password/hash di screenshot.
- **OPS-01** Booking detail, filter status, serah terima, pengembalian normal, dua klik untuk aksi sama tidak menghasilkan dua catatan.
- **OPS-02** Pembatalan `confirmed` -> permohonan -> tinjauan Staff/Admin; refund tetap dummy administratif.
- **INV-01** Produk/kategori/paket CRUD sesuai izin, stok rentang dan maintenance, larangan pengurangan total di bawah alokasi.
- **REP-01** Untuk maintenance insiden hilang baru di database *uji*: sebelum replacement `received`, aksi resolve harus ditolak; sesudah `received` + verifikasi fisik dan catatan harus berhasil. Jangan ulangi pada insiden #2 yang sudah resolved.
- **ADM-01** Hanya Admin dapat membuat/menonaktifkan Staff, melihat audit; catatan status dan role tidak boleh diedit oleh Staff biasa.
- **ART-01** Artikel draft tidak tampil publik; publish tampil; archive hilang; akses pengelolaan sesuai kebijakan.
- **DASH-01** Statistik Admin berdasarkan data database, grafik kosong jujur, pendapatan hanya dummy.
- **UI-01** Periksa state loading/empty/error/success/disabled, Tab/Enter/Escape, tema light/dark, breakpoint 360/390/768/1024/1440.

## Hasil audit dari source yang tersedia dalam lingkungan ini
- PASS pemeriksaan sintaks PHP file perbaikan; PASS tes regresi lima kasus status replacement (tanpa DB).
- PASS `tests/phase7b6-workspace-unit.php`: 28/28 pemeriksaan kontrak; PASS `phase5c23-unit.php`: 16/16; PASS `phase5c1-unit.php`: 26/26; PASS `phase5a-unit.php`: 21/21; PASS `phase5b-unit.php`: 36/36.
- FAIL `tests/phase4b-unit.php` pada dua pemeriksaan yang mencari `tools/expire-unpaid-phase4b.php`: file tersebut tidak tersedia pada snapshot ZIP sumber audit; 18/20. Perlu verifikasi apakah file hilang pada folder XAMPP aktual. Jangan klaim expiry scheduler PASS sampai dipastikan.
- PENDING pengujian HTTP/role/CSRF nyata, MySQL end-to-end pada database pengguna, laporan aktual, Firefox dan responsive. Hasil ini bukan Delivery Gate otomatis.
- PENDING bukti tiga artikel published untuk ketentuan tugas; screenshot sebelumnya pada Panduan menampilkan empty state. Jika database aktual masih kosong, perlu mengisi tiga artikel asli sebelum final.

## Standar penyerahan
Patch ini tidak mengubah UI, jadi seluruh keputusan visual sebelumnya tetap berlaku. Browser otomatis pengguna dan database pengguna tidak dapat diuji dalam container ini. Jalankan QA dengan akun Guest, User, Staff, Admin pada Firefox XAMPP dan dokumentasikan PASS/FAIL/PENDING serta screenshot relevan. Hindari menjalankan perintah yang menulis database tanpa backup.
