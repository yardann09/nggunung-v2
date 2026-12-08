# Nggunung.id V2 \| Analisis Kebutuhan dan Ruang Lingkup

**Status:** Baseline perencanaan, belum implementasi  
**Tanggal:** 21 November 2026  
**Produk:** Nggunung.id  
**Tagline:** Sewa Alat Camping, Siap Nanjak.  
**Pendekatan:** Rebuild terpisah dari proyek lama, PHP Native MVC +
Anti-Slop + DESIGN.md

## 1. Ringkasan produk

Nggunung.id V2 adalah aplikasi web manajemen reservasi peralatan camping
berbahasa Indonesia. Pengunjung dapat mencari alat atau paket, memeriksa
ketersediaan berdasarkan tanggal, melakukan pemesanan, dan memantau
statusnya. Staff memproses operasional sewa. Admin mengelola katalog,
pengguna internal, dan laporan.

**Masalah yang diselesaikan:** informasi stok yang tidak pasti, proses
pemesanan manual, benturan stok pada tanggal yang sama, dan pencatatan
operasional yang sulit dipantau.

**Sasaran utama:** alur
`cari perlengkapan -> pilih tanggal -> lihat stok -> pesan -> verifikasi/pembayaran simulasi -> ambil -> kembalikan`
yang jelas, aman, dan mudah digunakan di ponsel.

**Keputusan awal:** tidak mewarisi kode proyek lama sebagai fondasi.
Spesifikasi bisnis penting dipertahankan, implementasi disusun dan diuji
ulang.

## 2. Pengguna dan kebutuhan

| Peran | Tujuan                        | Hak akses inti                                                                                                      |
|-------|-------------------------------|---------------------------------------------------------------------------------------------------------------------|
| Guest | Melihat pilihan dan cara sewa | Beranda, katalog, detail, artikel, bantuan, cek booking dengan verifikasi, login dan register                       |
| User  | Menyewa dan memantau pesanan  | Seluruh hak Guest, checkout, riwayat, profil, permintaan pembatalan                                                 |
| Staff | Memproses operasional harian  | Booking, verifikasi pengambilan/pengembalian, pembatalan, pengembalian dana simulasi, pantau inventaris sesuai izin |
| Admin | Mengelola usaha dan laporan   | Dashboard, katalog, kategori, paket, artikel, inventaris, akun staff, seluruh operasional dan laporan               |

**Prinsip akses:** `deny by default`. Endpoint memeriksa autentikasi dan
role di sisi server, bukan hanya menyembunyikan tombol.

## 3. Kebutuhan fungsional dan prioritas

### A. Publik dan katalog \[P0\]

- Beranda: identitas brand, formulir tanggal sewa, kategori yang
  benar-benar ada, produk unggulan yang diambil dari database, panduan
  sewa ringkas, kontak nyata.
- Katalog: alat dan paket tetap tampil walau stoknya nol, pencarian
  teks, filter kategori, harga, ketersediaan tanggal, pengurutan yang
  relevan, dan reset filter.
- Detail produk: nama, foto asli/placeholder yang jelas, deskripsi,
  spesifikasi, harga per hari, stok tersedia untuk rentang tanggal,
  ketentuan sewa, CTA yang mengikuti stok.
- Artikel minimal tiga tulisan tentang persiapan camping yang relevan.
  Artikel benar-benar memiliki halaman tujuan.
- Cek booking: input kode booking serta email atau telepon yang cocok;
  akses status hanya setelah verifikasi.

### B. Autentikasi \[P0\]

- Register akun User dengan email unik dan password yang di-hash.
- Login, logout, pesan kesalahan yang aman, CSRF, regenerasi session ID
  setelah login.
- Redirect: login normal User menuju Beranda; login dari checkout
  kembali ke checkout; Staff dan Admin ke dashboard masing-masing.
- Halaman dan tindakan privat terlindungi role guard.

### C. Reservasi \[P0\]

- Satu booking hanya untuk satu jenis alat **atau** satu paket, dengan
  kuantitas 1-10 (dibatasi stok nyata).
- Input tanggal mulai dan selesai dalam format `YYYY-MM-DD`; mulai tidak
  sebelum hari ini, selesai tidak mendahului mulai, tanggal mulai
  maksimal 365 hari dari hari ini, durasi maksimal 30 hari. Interpretasi
  harga/durasi dijelaskan konsisten di UI.
- Stok tersedia dihitung untuk keseluruhan rentang tanggal dengan
  perhitungan overlap inklusif: `start_a <= end_b AND end_a >= start_b`.
- Reservasi menahan stok sementara selama 30 menit saat status `pending`
  dan pembayaran `unpaid` belum kedaluwarsa.
- Pending unpaid melewati `payment_expires_at` diubah menjadi
  `cancelled` dengan alasan `expired_unpaid`, stok kembali tersedia;
  proses harus idempoten.
- Cegah overselling dengan transaksi database dan penguncian baris
  inventaris yang relevan. Lakukan ulang validasi stok *di dalam
  transaksi* sebelum menyimpan.
- Kode booking unik dengan pola `NGG-YYYYMMDD-####` atau penanganan
  collision yang setara; penomoran harus aman saat paralel.
- Halaman checkout merangkum alat, tanggal, jumlah, harga, kontak, batas
  waktu pembayaran, status, dan langkah berikutnya.
- Pembayaran awal hanya **simulasi**, tidak tersambung ke uang
  sungguhan, gateway, atau QR pembayaran nyata.
- Permohonan pembatalan dari booking confirmed dicatat sebagai
  `cancellation_pending`; hanya tindakan Staff/Admin yang sah mengubah
  status final dan memengaruhi stok menurut aturan operasional.

### D. Operasional Staff \[P1\]

- Daftar dan detail booking dengan pencarian, filter status, dan urutan
  tanggal.
- Konfirmasi pembayaran simulasi, kesiapan alat, serah-terima, dan
  pengembalian. Setiap perubahan status memiliki otorisasi dan jejak
  audit.
- Tindak lanjut pembatalan dan refund simulasi sesuai kebijakan yang
  tertulis.
- Tampilan jumlah stok fisik, stok teralokasi, stok tersedia, dan alat
  tidak layak sewa/perawatan jika fitur ini diaktifkan.

### E. Admin dan pelaporan \[P1\]

- CRUD kategori, alat, paket, foto dan informasi sewa, inventaris,
  artikel, akun Staff.
- Dashboard metrik berbasis query database: booking menurut periode,
  pembatalan, dan tingkat pemakaian stok.
- Grafik memiliki judul, satuan, periode, definisi metrik dan keadaan
  kosong. Tidak menampilkan statistik palsu.
- Tidak memberi hak manajemen akun Admin kepada Staff kecuali dinyatakan
  eksplisit.

### F. Peningkatan setelah MVP \[P2\]

- Ekspor laporan CSV; notifikasi email; kalender ketersediaan yang lebih
  kaya; sistem deposit/denda; audit logging lanjutan; integrasi payment
  gateway nyata setelah analisis keamanan dan bisnis tersendiri.

## 4. Alur utama pengguna

1.  Pengunjung memilih tanggal sewa, menelusuri katalog, dan membuka
    detail produk.
2.  Sistem menghitung dan memperlihatkan stok tersedia pada rentang
    tanggal itu.
3.  Pengguna memilih jumlah unit dan lanjut checkout; jika belum login,
    diarahkan ke login lalu kembali ke checkout.
4.  Checkout mengulang validasi stok melalui transaksi dan menyimpan
    booking pending dengan tenggat simulasi 30 menit.
5.  Pengguna dapat melihat status. Status confirmed memunculkan
    informasi pengambilan yang relevan; QR dummy tidak diberi kesan
    sebagai tiket resmi.
6.  Staff memproses persiapan, serah-terima, pengembalian, dan
    pembatalan melalui dashboard.

## 5. Model data awal (konseptual)

| Entitas                 | Data penting                                                                                                              | Catatan                                                        |
|-------------------------|---------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------------------|
| `users`                 | id, name, email, password_hash, phone, role, timestamps                                                                   | Role: user/staff/admin                                         |
| `categories`            | id, name, slug                                                                                                            | Referensi kategori                                             |
| `products`              | id, category_id, type, slug, name, description, daily_price, status                                                       | Type alat/paket; katalog tidak menyembunyikan stok kosong      |
| `product_images`        | id, product_id, path, alt_text, sort_order                                                                                | Simpan aset legal/diizinkan                                    |
| `inventory`             | id, product_id, total_units, unavailable_units                                                                            | Aturan stok paket ditetapkan konsisten dengan model stok paket |
| `bookings`              | id, booking_code, user_id, product_id, qty, start_date, end_date, total_price, status, payment_status, payment_expires_at | Transaksi dan indeks overlap                                   |
| `booking_contacts`      | booking_id, contact_name, email, phone                                                                                    | Hindari kebocoran data di halaman cek booking                  |
| `cancellation_requests` | booking_id, reason, status, reviewed_by, timestamps                                                                       | Status pengajuan terpisah dari status booking                  |
| `booking_events`        | booking_id, actor_id, event_type, payload, created_at                                                                     | Riwayat perubahan penting                                      |
| `articles`              | id, slug, title, summary, body, published_at, status                                                                      | Minimal 3 artikel terbit                                       |

**Keputusan database yang masih perlu diimplementasikan:** detail item
paket vs stok paket mandiri, semantik durasi dan hari pembayaran,
penyusutan stok saat serah-terima, dan penanganan kondisi alat rusak.
Ini harus diputuskan sebelum finalisasi skema SQL.

## 6. Non-fungsional, keamanan, dan mutu

- Teknologi: PHP Native 8.x, MVC ringan, front controller
  `/public/index.php`, PDO MySQL/MariaDB, Tailwind CSS, XAMPP Windows
  (`http://localhost:8080/...` sesuai konfigurasi virtual host).
- Pemisahan `/public`, `/app`, `/config`, `/resources/views`, dan aset.
  Konfigurasi sensitif tidak boleh bisa diakses lewat web.
- Query database menggunakan prepared statements. Output dinetralkan
  terhadap XSS. Token CSRF pada aksi state-changing. Validasi di server
  wajib, sekalipun ada validasi JavaScript.
- Kontrol akses per route dan per record; login dibatasi percobaan
  sesuai kemampuan implementasi. Error server tidak menampilkan stack
  trace pada mode produksi.
- Proses kedaluwarsa diperiksa pada alur kritis, dengan opsi
  scheduler/cron untuk ketepatan waktu operasional; tanpa scheduler
  tidak boleh mengklaim pembatalan terjadi persis pada detik ke-30
  menit.
- Aksesibilitas: target WCAG 2.2 AA untuk warna, navigasi keyboard,
  label, fokus, ukuran target, feedback kesalahan dan responsive reflow.
- Tema: sediakan light/dark toggle yang berfungsi di seluruh halaman
  publik dan dashboard; light menjadi default awal, pilihan pengguna
  disimpan untuk kunjungan berikutnya, dan kedua tema harus diuji untuk
  seluruh komponen serta state.
- Responsif: dukungan praktis 360, 390, 768, 1024, 1440 piksel. Tidak
  ada horizontal scroll tak disengaja.
- Kinerja: aset foto teroptimasi, ukuran eksplisit, gambar hero dimuat
  prioritas, gambar di bawah layar dapat di-lazy-load. Angka hasil
  Lighthouse hanya dicantumkan setelah pengukuran.
- Seluruh UI menggunakan bahasa Indonesia; format tanggal manusiawi
  dengan penyimpanan ISO; mata uang Rupiah.

## 7. Kriteria penerimaan awal

| ID    | Skenario uji                                    | Hasil yang diharapkan                                                                                     |
|-------|-------------------------------------------------|-----------------------------------------------------------------------------------------------------------|
| AC-01 | Guest membuka produk habis                      | Produk terlihat, status stok kosong jelas, booking tidak bisa diteruskan                                  |
| AC-02 | Rentang tanggal valid dan qty \<= tersedia      | Checkout bisa dilanjutkan                                                                                 |
| AC-03 | Qty melebihi sisa stok                          | Ditolak di server dengan pesan jelas                                                                      |
| AC-04 | Dua browser checkout pada stok terakhir         | Tidak terjadi oversell                                                                                    |
| AC-05 | Booking unpaid kedaluwarsa                      | Status dibatalkan dan stok dilepas setelah penangan kedaluwarsa berjalan                                  |
| AC-06 | Kode benar, kontak salah pada cek booking       | Tidak membocorkan status/detail booking                                                                   |
| AC-07 | User membuka route Staff/Admin                  | Ditolak secara server-side                                                                                |
| AC-08 | Pembatalan confirmed diajukan User              | Pengajuan berstatus pending, belum otomatis disetujui                                                     |
| AC-09 | Navigasi mobile dan form keyboard-only          | Tetap fungsional dengan fokus terlihat                                                                    |
| AC-10 | Dashboard tanpa data                            | Empty state yang jujur, tidak ada grafik atau angka karangan                                              |
| AC-11 | Pengguna mengganti light/dark theme lalu reload | Tema berubah di seluruh halaman, tetap terbaca, dapat dioperasikan dengan keyboard, dan pilihan tersimpan |

Semua AC di atas berstatus **belum diuji** untuk V2.

## 8. Roadmap pembangunan

| Fase            | Hasil konkret                                                | Syarat selesai                                 |
|-----------------|--------------------------------------------------------------|------------------------------------------------|
| 0\. Blueprint   | Analisis kebutuhan dan `DESIGN.md`                           | Review ruang lingkup dan desain                |
| 1\. Fondasi     | Struktur MVC, database, routing, design tokens, layout dasar | Server lokal dan migrasi berjalan              |
| 2\. Identitas   | Login, register, role, CSRF                                  | Uji akses dan auth lulus                       |
| 3\. Pengunjung  | Beranda, katalog, detail, artikel, responsive                | Semua navigasi dan filter fungsional           |
| 4\. Reservasi   | Checkout, overlap stok, transaksi, timeout, cek booking      | Uji stok, concurrency, expire lulus            |
| 5\. Operasional | Dashboard Staff/Admin, CRUD dan pelaporan                    | Seluruh izin dan alur status teruji            |
| 6\. Audit       | Pengujian UI, aksesibilitas, responsivitas, keamanan dasar   | Temuan prioritas kritis ditutup; laporan jujur |

## 9. Batasan dan keputusan produk

- V2 dimulai sebagai **proyek baru**, tidak menimpa database atau source
  code V1.
- Identitas warna Forest Green dan Cream dipertahankan, tetapi layout
  tidak menyalin template merek populer.
- Data produk, ulasan, metrik, foto, kontak, harga, dan ketersediaan
  harus nyata atau secara eksplisit berlabel placeholder.
- Penggunaan Anti-Slop adalah proses audit desain, copy, aksesibilitas,
  mobile, dan kualitas kode. Anti-Slop bukan pengganti pengujian
  fungsional.
- Karena belum ada aset logo/foto brand resmi yang dilampirkan,
  `DESIGN.md` menyebut **arah visual** dan placeholder, bukan mengklaim
  aset final.

## 10. Referensi

- Repository Anti-Slop asli:
  <https://github.com/miqdadbadjuber/anti-slop>
- Panduan penggunaan:
  <https://github.com/miqdadbadjuber/anti-slop/blob/main/GUIDE.md>
- Dokumen pasangan: [`DESIGN.md`](DESIGN.md)
