# Dokumentasi Proyek Nggunung.id V2

**Aplikasi web reservasi peralatan camping**
UAS Pemrograman Web · Pendidikan Teknik Informatika dan Komputer · FKIP Universitas Sebelas Maret
Pengembang: **Yardan Raditya Laksana** (individu) · Versi dokumen: 8 Desember 2026

| | |
|---|---|
| URL Web Live | https://nggunung.infinityfreeapp.com (otomatis diarahkan ke `/public/`) |
| Repository Git | https://github.com/yardann09/nggunung-v2 (branch yang dinilai: `main`) |
| Akun demo | Admin `admin@demo.test` / `Admin#2026` · Staff `staff@demo.test` / `Staff#2026` · User `user@demo.test` / `User#2026` |

### Catatan

- Web berjalan **24 jam**. Hanya dua tindakan Staff, yaitu **catat pengambilan** dan **terima pengembalian**, yang aktif
  pada **jam operasional 08.00–17.00 WIB** (aturan bisnis, lihat bagian 3.1). Di luar jam itu tombolnya nonaktif dan
  muncul kembali pukul 08.00 WIB. Zona waktu diatur aplikasi ke `Asia/Jakarta`, jadi tidak bergantung pada lokasi server.
- Fitur lain tetap bisa dicoba kapan saja: katalog, cek stok, checkout, pembayaran simulasi, pengajuan dan peninjauan
  pembatalan, perawatan dan penggantian unit, inventaris, kategori, artikel, dashboard Admin, kelola akun, dan audit.
- **Contoh alur serah-terima lengkap** tersedia pada data live (login Staff atau Admin → *Booking & serah-terima*):
  - `NGG-20261207-0004` (Tenda Dome 4 Orang): pengambilan → pengembalian normal → selesai.
  - `NGG-20261207-0005` (Headlamp): pengambilan → pengembalian dengan 1 unit hilang → perawatan → pengganti diterima →
    perawatan selesai. Jejaknya juga terlihat di *Perawatan alat* dan *Catatan tindakan petugas* (Admin).
- Pembayaran hanya **simulasi**; tidak ada uang yang ditransfer atau ditagih.

---

## Daftar isi

1. [Ringkasan produk](#1-ringkasan-produk)
2. [Jobdesk anggota](#2-jobdesk-anggota)
3. [Proses bisnis](#3-proses-bisnis)
4. [Diagram](#4-diagram)
5. [Arsitektur dan struktur kode](#5-arsitektur-dan-struktur-kode)
6. [Database](#6-database)
7. [Penerapan teknologi dan penggunaan AI](#7-penerapan-teknologi-dan-penggunaan-ai)
8. [Keamanan](#8-keamanan)
9. [UI/UX](#9-uiux)
10. [Pengujian](#10-pengujian)
11. [Deployment](#11-deployment)
12. [Keterbatasan dan pengembangan lanjutan](#12-keterbatasan-dan-pengembangan-lanjutan)

---

## 1. Ringkasan produk

Nggunung.id V2 adalah aplikasi web berbahasa Indonesia untuk menyewakan peralatan camping. Masalah yang diselesaikan:
informasi stok yang tidak pasti, pemesanan manual, benturan stok pada tanggal yang sama, dan pencatatan operasional yang
sulit dipantau.

Alur utama: **cari perlengkapan → pilih tanggal → lihat stok → pesan → bayar (simulasi) → ambil → kembalikan**.

| Peran | Tujuan | Hak akses inti |
|---|---|---|
| Guest | Melihat pilihan dan cara sewa | Beranda, katalog, detail produk, artikel panduan, aturan sewa, cek booking, login, daftar |
| User | Menyewa dan memantau pesanan | Semua hak Guest, checkout, pembayaran simulasi, riwayat sewa, profil, pengajuan pembatalan |
| Staff | Memproses operasional harian | Serah-terima pengambilan dan pengembalian, perawatan alat, penggantian unit, peninjauan pembatalan, inventaris, kategori, artikel |
| Admin | Mengelola usaha dan laporan | Semua hak Staff, dashboard usaha, kelola akun User/Staff/Admin, hapus permanen artikel dan kategori, catatan tindakan petugas (audit) |

Prinsip akses *deny by default*: setiap endpoint memeriksa login dan peran di server, bukan hanya menyembunyikan tombol.

## 2. Jobdesk anggota

Proyek dikerjakan **secara individu**. Seluruh peran dijalankan oleh satu orang:

| Anggota | Peran | Tanggung jawab dan hasil |
|---|---|---|
| Yardan Raditya Laksana | Analis sistem | Menyusun analisis kebutuhan, peran pengguna, aturan bisnis, prioritas fitur, dan kriteria penerimaan (`docs/perancangan/ANALISIS_KEBUTUHAN.md`) |
| | Perancang UI/UX | Menyusun sistem desain (warna, tipografi, komponen, tema gelap, aturan gerak) dan spesifikasi halaman (`docs/perancangan/DESIGN.md` dan addendum) |
| | Perancang database | Merancang 21 tabel, relasi, constraint, alokasi stok berbasis tanggal, dan migrasi (`database/`) |
| | Pengembang backend | Router, MVC, autentikasi, role guard, checkout bertransaksi, operasional Staff, perawatan, audit, dashboard Admin |
| | Pengembang frontend | View PHP, CSS (Tailwind + kustom), JavaScript vanilla, tampilan responsif dan tema terang/gelap |
| | Penguji (QA) | Menulis tes unit/kontrak/integrasi, menjalankan checklist QA 16 butir di XAMPP, smoke test HTTP |
| | DevOps dan dokumentasi | Deployment ke hosting, repository Git, README, dan dokumen ini |

Riwayat pengerjaan per fase (Fase 2 sampai 7B-6.16) tercatat di `docs/riwayat-fase/`.

## 3. Proses bisnis

### 3.1 Aturan bisnis

| Aturan | Nilai |
|---|---|
| Isi satu booking | Satu jenis alat **atau** satu paket, jumlah 1–10 unit (dibatasi stok nyata) |
| Tanggal sewa | Mulai tidak sebelum hari ini, paling jauh 365 hari ke depan; durasi maksimal 30 hari, dihitung inklusif |
| Harga | Harga per hari × jumlah hari (inklusif) × jumlah unit; harga dikunci saat booking dibuat |
| Ketersediaan | Total unit − unit perawatan − alokasi aktif yang tumpang tindih (`mulai_a ≤ selesai_b` dan `selesai_a ≥ mulai_b`) |
| Paket | Paket mengalokasikan kapasitas paket **dan** setiap komponen alatnya |
| Penahanan stok | Booking `pending` menahan stok 30 menit; lewat batas tanpa bayar menjadi `cancelled` (otomatis, idempoten) |
| Pembayaran | Hanya simulasi; tidak ada uang, gateway, atau QR pembayaran nyata |
| Jam operasional | Pengambilan dan pengembalian 08.00–17.00 WIB; pengembalian sampai 18.00 WIB dengan janji khusus |
| Pengembalian | Seluruh unit satu booking dikembalikan sekaligus pada hari terakhir |
| Rusak/hilang | Unit rusak masuk perawatan; unit hilang wajib diganti dan perawatannya baru bisa ditutup setelah pengganti diterima |
| Pembatalan | User mengajukan dari booking `confirmed` → `cancellation_pending`; hanya Staff/Admin yang memutuskan |
| Penghapusan data | Data yang punya riwayat transaksi (produk, akun, booking) tidak dihapus permanen: produk diarsipkan, akun dinonaktifkan, booking dibatalkan. Admin dapat menghapus permanen artikel draf/arsip dan kategori yang tidak dipakai produk |
| Denda dan deposit | Belum berlaku (rencana P2) |

### 3.2 Alur end-to-end

**(a) Pemesanan dan pembayaran**

```mermaid
flowchart TD
    A([Pengunjung membuka Beranda/Katalog]) --> B[Pilih tanggal mulai dan selesai]
    B --> C[Sistem menghitung stok tersedia<br/>untuk seluruh rentang]
    C --> D{Stok cukup?}
    D -- Tidak --> B
    D -- Ya --> E{Sudah login?}
    E -- Belum --> F[Login / daftar akun User] --> G
    E -- Sudah --> G[Checkout: isi kontak]
    G --> H[[Transaksi DB: kunci inventaris, validasi ulang stok,<br/>buat booking pending + alokasi + kode NGG-YYYYMMDD-####]]
    H --> I{Bayar simulasi<br/>dalam 30 menit?}
    I -- Tidak --> J([Booking cancelled, stok kembali])
    I -- Ya --> K([Booking confirmed · paid])
```

**(b) Pembatalan, serah-terima, dan perawatan**

```mermaid
flowchart TD
    K([Booking confirmed · paid]) --> L{User mengajukan pembatalan?}
    L -- Ya --> M[cancellation_pending] --> N{Keputusan Staff}
    N -- Disetujui --> O([cancelled · refunded, stok dilepas])
    N -- Ditolak --> K
    L -- Tidak --> P[Hari H, 08.00–17.00 WIB:<br/>Staff mencatat pengambilan]
    P --> Q[Booking ongoing]
    Q --> R[Staff menerima pengembalian sekaligus<br/>dan mencatat unit rusak/hilang]
    R --> S([Booking completed])
    R --> T{Ada unit rusak/hilang?}
    T -- Tidak --> Y
    T -- Ya --> U[Perawatan alat dibuka,<br/>unit tidak bisa disewa]
    U --> V{Unit hilang?}
    V -- Ya --> W[Kewajiban penggantian →<br/>pengganti diterima] --> X
    V -- Tidak --> X[Staff memeriksa kelayakan<br/>dan menyelesaikan perawatan]
    X --> Y([Unit tersedia untuk disewa])
```

### 3.3 Pengelolaan data (CRUD)

| Data | Create | Read | Update | Delete |
|---|---|---|---|---|
| Produk dan paket (Staff/Admin) | Tambah alat atau paket beserta komponen | Katalog, detail produk, daftar inventaris | Nama, harga, stok, komponen, status | **Arsip** (soft delete). Ditolak bila masih ada booking aktif atau masih menjadi komponen paket aktif |
| Kategori (Staff/Admin) | Tambah kategori | Daftar kategori dan filter katalog | Nama, deskripsi, aktif/nonaktif | **Nonaktif** (Staff/Admin) atau **hapus permanen** (khusus Admin, hanya bila tidak dipakai produk mana pun) |
| Artikel (Staff/Admin) | Tulis artikel draf/terbit | Halaman artikel publik dan kelola artikel | Ubah isi dan status | **Arsip** (Staff/Admin) atau **hapus permanen** (khusus Admin, hanya artikel draf/arsip) |
| Akun (Admin) | Pendaftaran User, Admin membuat akun Staff | Kelola akun | Ubah peran | **Nonaktif** (soft delete) |
| Booking (User/Staff) | Checkout | Pesanan, riwayat, status, cek booking | Pembayaran, pengambilan, pengembalian | **Batal** lewat alur pembatalan dan refund |
| Profil (User) | Saat mendaftar | Halaman profil | Nama, email, telepon, kata sandi | — |

Hapus permanen dibatasi pada data yang tidak dirujuk transaksi. Data yang dipakai riwayat booking atau audit memakai
soft delete agar laporan dan jejak transaksi lama tetap utuh; foreign key `ON DELETE RESTRICT` juga menolak penghapusan
yang merusak relasi. Setiap penghapusan permanen wajib dicentang konfirmasinya, dilindungi CSRF, berjalan dalam transaksi,
dan tercatat di catatan tindakan petugas lengkap dengan nama data yang dihapus.

## 4. Diagram

### 4.1 Use case

```mermaid
flowchart LR
    subgraph Publik
        direction TB
        UC1[Lihat katalog & detail]
        UC2[Cek stok per tanggal]
        UC3[Baca artikel & aturan sewa]
        UC4[Cek booking kode + email]
        UC5[Daftar / login]
    end
    subgraph Penyewa
        direction TB
        UC6[Checkout & pembayaran simulasi]
        UC7[Riwayat sewa & status]
        UC8[Ajukan pembatalan]
        UC9[Ubah profil & kata sandi]
    end
    subgraph Operasional
        direction TB
        UC10[Catat pengambilan]
        UC11[Terima pengembalian, catat rusak/hilang]
        UC12[Perawatan & penggantian unit]
        UC13[Tinjau pembatalan]
        UC14[Kelola inventaris, paket, kategori, artikel]
    end
    subgraph Manajemen
        direction TB
        UC15[Dashboard laporan & grafik]
        UC16[Kelola akun User/Staff/Admin]
        UC17[Catatan tindakan petugas]
    end
    G((Guest)) --> Publik
    U((User)) --> Penyewa
    U --> Publik
    S((Staff)) --> Operasional
    A((Admin)) --> Manajemen
    A --> Operasional
```

### 4.2 Status booking

```mermaid
stateDiagram-v2
    [*] --> pending: checkout (unpaid, stok ditahan 30 menit)
    pending --> confirmed: pembayaran simulasi (paid)
    pending --> cancelled: lewat batas bayar (expired_unpaid)
    confirmed --> cancellation_pending: User mengajukan pembatalan
    cancellation_pending --> cancelled: Staff menyetujui (refunded)
    cancellation_pending --> confirmed: Staff menolak
    confirmed --> ongoing: Staff mencatat pengambilan
    ongoing --> completed: Staff menerima seluruh unit
    completed --> [*]
    cancelled --> [*]
```

### 4.3 Checkout tanpa overselling

```mermaid
sequenceDiagram
    actor U as User
    participant C as CheckoutController
    participant M as BookingWriter (Model)
    participant DB as MariaDB
    U->>C: POST checkout-simpan (CSRF, produk, tanggal, jumlah, kontak)
    C->>C: Validasi CSRF, login, tanggal, jumlah
    C->>M: create(...)
    M->>DB: BEGIN
    M->>DB: SELECT inventory ... FOR UPDATE (alat atau semua komponen paket)
    M->>DB: Hitung alokasi aktif yang tumpang tindih
    alt stok cukup
        M->>DB: Nomor urut harian (booking_code_sequences, FOR UPDATE)
        M->>DB: INSERT bookings (pending, unpaid, payment_expires_at = +30 menit)
        M->>DB: INSERT booking_allocations, booking_contacts, booking_events
        M->>DB: COMMIT
        C-->>U: 303 ke halaman pesanan NGG-YYYYMMDD-####
    else stok tidak cukup
        M->>DB: ROLLBACK
        C-->>U: 422 pesan stok tidak cukup, tidak ada booking dibuat
    end
```

### 4.4 Pengembalian, perawatan, dan penggantian

```mermaid
flowchart TD
    A[Booking ongoing] --> B[Staff membuka detail booking]
    B --> C[Isi jumlah rusak, jumlah hilang, catatan kondisi]
    C --> D[[Transaksi: simpan booking_returns + booking_return_items,<br/>lepas alokasi, status completed]]
    D --> E{rusak + hilang > 0?}
    E -- Tidak --> F([Stok langsung tersedia])
    E -- Ya --> G[maintenance_records open,<br/>inventory.maintenance_units bertambah]
    G --> H{Ada unit hilang?}
    H -- Tidak --> K
    H -- Ya --> I[Catat kewajiban penggantian<br/>replacement_cases: requested]
    I --> J[Pengganti diterima: received]
    J --> K[Staff memeriksa kelayakan lalu<br/>menyelesaikan perawatan]
    K --> L([maintenance resolved, unit kembali tersedia])
    G -. menyelesaikan sebelum pengganti diterima .-> X[Ditolak sistem]
```

### 4.5 Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ bookings : memesan
    users ||--o{ articles : menulis
    users ||--o{ staff_audit_logs : melakukan
    categories ||--o{ products : mengelompokkan
    products ||--|| inventory : memiliki
    products ||--o{ product_images : punya
    products ||--o{ package_components : "paket berisi"
    products ||--o{ bookings : dipesan
    bookings ||--|| booking_contacts : kontak
    bookings ||--o{ booking_allocations : mengalokasikan
    inventory ||--o{ booking_allocations : dialokasikan
    package_components ||--o{ booking_allocations : sumber
    bookings ||--o{ booking_events : jejak
    bookings ||--o{ cancellation_requests : pembatalan
    bookings ||--o{ return_appointments : janji
    bookings ||--o| booking_returns : pengembalian
    booking_returns ||--o{ booking_return_items : rincian
    booking_allocations ||--o{ booking_return_items : diperiksa
    booking_return_items ||--o| maintenance_records : membuka
    inventory ||--o{ maintenance_records : dirawat
    maintenance_records ||--o| replacement_cases : penggantian
    inventory ||--o{ inventory_movements : mutasi

    users {
        bigint id PK
        varchar email UK
        varchar password_hash
        enum role "user/staff/admin"
        tinyint is_active
    }
    categories {
        bigint id PK
        varchar name
        varchar slug UK
    }
    products {
        bigint id PK
        bigint category_id FK
        enum product_type "item/package"
        enum stock_mode "direct/components"
        varchar slug UK
        bigint daily_price
        enum status "draft/active/archived"
    }
    inventory {
        bigint id PK
        bigint product_id FK
        smallint total_units
        smallint maintenance_units
    }
    package_components {
        bigint id PK
        bigint package_product_id FK
        bigint component_product_id FK
        smallint units_per_package
    }
    bookings {
        bigint id PK
        varchar booking_code UK
        bigint user_id FK
        bigint product_id FK
        tinyint quantity
        date start_date
        date end_date
        bigint total_price
        enum status
        enum payment_status
        datetime payment_expires_at
    }
    booking_allocations {
        bigint id PK
        bigint booking_id FK
        bigint inventory_id FK
        enum allocation_role "primary/component"
        smallint allocated_units
        datetime released_at
    }
    booking_return_items {
        bigint id PK
        bigint booking_return_id FK
        bigint booking_allocation_id FK
        smallint returned_units
        smallint damaged_units
        smallint missing_units
    }
    maintenance_records {
        bigint id PK
        bigint inventory_id FK
        smallint quantity
        smallint missing_units
        enum status "open/in_progress/resolved"
    }
    replacement_cases {
        bigint id PK
        bigint maintenance_record_id FK
        enum status "requested/received/cancelled"
    }
```

Tabel pendukung yang tidak digambar agar diagram tetap terbaca: `booking_code_sequences` (nomor urut kode booking per
hari), `login_rate_limits` (pembatasan percobaan login), `product_images`, `booking_contacts`, `booking_events`,
`cancellation_requests`, `return_appointments`, `booking_returns`, `inventory_movements`, `staff_audit_logs`, `articles`.
Kolom lengkap ada di `database/migrations/`.

## 5. Arsitektur dan struktur kode

```mermaid
flowchart LR
    B[Browser] -->|"index.php?r=rute"| FC[public/index.php<br/>front controller]
    FC --> R[Core/Router]
    R --> MW[Middleware/Guards<br/>login + peran]
    MW --> C[Controllers]
    C --> CS[Core/Csrf]
    C --> SV[Services<br/>validasi, format tampilan]
    C --> MD[Models<br/>query + transaksi]
    MD --> DB[(MariaDB via PDO)]
    C --> V[Core/View → resources/views<br/>layout publik / staff / admin]
    V --> B
```

| Folder | Isi | Jumlah file |
|---|---|---|
| `app/Controllers` | Alur request per fitur: katalog, produk, checkout, pembayaran, pesanan, akun, operasional, perawatan, pembatalan, inventaris, kategori, artikel, akun admin, dashboard | 16 |
| `app/Models` | Akses data dan aturan bisnis bertransaksi: katalog, stok, booking, operasional sewa, perawatan, insiden, audit, dashboard | 16 |
| `app/Services` | Validasi input dan helper tampilan tanpa database: tanggal sewa, aturan booking, aturan akun, tampilan katalog/booking, pembatas login | 13 |
| `app/Core`, `app/Middleware` | Router, View, Database (dengan penjaga nama database), Csrf, Guards | 6 |
| `resources/views` | Template halaman publik, user, staff, admin, komponen, dan layout | 47 |
| `public/assets` | 30 file CSS, 14 file JavaScript, gambar produk dan ilustrasi | — |
| `tests` | Tes unit, kontrak tampilan, regresi keamanan, integrasi terisolasi | 41 |
| `tools` | Skrip CLI database (lihat bagian 6) | 5 |

Konvensi kode: `declare(strict_types=1)`, namespace `App\...`, satu kelas per file, query selalu prepared statement,
perubahan multi-tabel selalu di dalam transaksi, pesan untuk pengguna dalam Bahasa Indonesia. Aturan bisnis yang tidak
jelas dari kodenya diberi komentar singkat (misalnya penjaga database, alasan FK `RESTRICT`, penghitungan "hemat" paket).

## 6. Database

- **21 tabel** InnoDB utf8mb4. Waktu disimpan UTC (`SET time_zone = '+00:00'`) dan ditampilkan WIB.
- Stok fisik ada di `inventory` (`total_units`, `maintenance_units`). Unit yang tersewa pada suatu tanggal **tidak disimpan
  sebagai angka**, tetapi dihitung dari `booking_allocations` yang aktif dan tumpang tindih, sehingga tidak bisa
  "melenceng" dari data booking.
- Integritas dijaga constraint: CHECK (jumlah unit ≥ 1, tanggal selesai ≥ mulai, unit rusak ≤ unit kembali, unit hilang ≤
  jumlah perawatan, peran alokasi sesuai sumber komponen), UNIQUE (kode booking, email, slug), dan FK `RESTRICT`.
- Migrasi berurutan di `database/migrations/` dengan panduan di `database/README.md`.

| Skrip CLI | Fungsi |
|---|---|
| `tools/upgrade-clean-db.php` | Menyelaraskan database lama ke skema final; idempoten (`--check` lalu `--apply`); termasuk penyesuaian FK agar bisa diimpor di hosting |
| `tools/set-demo-accounts.php` | Membuat atau menyesuaikan tiga akun demo wajib |
| `tools/seed-katalog.php` | Mengisi 6 kategori, 16 alat, 3 paket lewat aturan aplikasi, dan mendaftarkan foto |
| `tools/expire-unpaid-phase4b.php` | Membatalkan booking pending yang kedaluwarsa (juga berjalan otomatis saat katalog dibuka) |

Penjaga database (`App\Core\Database::isAllowedName`) hanya mengizinkan database V2 (`nggunung_v2_clean`, atau nama
hosting berakhiran `_nggunung_v2`), sehingga aplikasi tidak bisa tersambung ke database V1 secara tidak sengaja.

## 7. Penerapan teknologi dan penggunaan AI

### 7.1 Pilihan stack

| Teknologi | Alasan |
|---|---|
| **PHP 8 native + MVC sederhana** | Tujuan mata kuliah adalah memahami dasar web (request, routing, session, query). Tanpa framework, setiap lapisan terlihat dan bisa dijelaskan. Struktur MVC tetap dipakai agar kode rapi |
| **MariaDB/MySQL + PDO** | Tersedia di XAMPP dan hampir semua hosting PHP. PDO memberi prepared statement dan transaksi yang dibutuhkan untuk anti-overselling |
| **Tailwind CSS v4 (hasil build) + CSS kustom** | Reset dan utilitas dasar dari Tailwind; tampilan khusus (warna hutan, tipografi Lora + DM Sans) di CSS per fitur. Tidak butuh Node.js saat aplikasi berjalan |
| **JavaScript vanilla** | Interaksi ringan (menu, tema, galeri, slider, parallax hero, validasi form) tanpa library tambahan, sehingga cepat dan kompatibel dengan Content Security Policy |
| **XAMPP → InfinityFree** | Lingkungan lokal yang sama dengan hosting PHP + MySQL gratis, sehingga kode berjalan tanpa perubahan |

Library pihak ketiga: tidak ada dependensi Composer atau npm saat runtime. Tailwind hanya dipakai saat build CSS.

### 7.2 Penggunaan AI

AI dipakai sebagai **asisten**, bukan pengganti keputusan. Semua keputusan bisnis, desain, dan hasil akhir ditinjau dan
diuji sendiri oleh pengembang.

| Tahap | Alat AI | Bentuk bantuan |
|---|---|---|
| Fase 2 – 7B-6.16 (pengembangan) | ChatGPT (OpenAI), diarahkan oleh `AGENTS.md` dan panduan gaya `docs/ai/antislop.md` | Membantu menulis kode per fase sesuai `ANALISIS_KEBUTUHAN.md` dan `DESIGN.md`, dengan aturan: tidak membuat data/klaim fiktif dan tidak mengklaim PASS sebelum diuji |
| Finalisasi UAS (7–8 Desember 2026) | Claude (Anthropic) | Audit terhadap kriteria UAS, perbaikan bug migrasi MariaDB, fitur yang belum lengkap (profil, kontak, audit gabungan, grafik periode), pengolahan foto produk, smoke test otomatis, persiapan deployment, fitur hapus permanen artikel dan kategori, dan penyusunan dokumentasi |

Batasan yang diterapkan pada AI: foto produk diberi label "foto contoh produk sejenis", kredit foto berlisensi CC
dicantumkan, angka di dashboard dan "hemat" paket dihitung dari database, dan setiap butir uji hanya ditandai PASS setelah
dijalankan (hasilnya di `docs/CATATAN_FINAL_UAS.md`).

## 8. Keamanan

| Ancaman | Penanganan |
|---|---|
| SQL injection | Semua query memakai PDO prepared statement, `ATTR_EMULATE_PREPARES = false` |
| CSRF | Token di setiap form POST, diverifikasi `Csrf::requireValid()`; token salah ditolak 419 tanpa perubahan data |
| Akses tanpa hak | `Guards::requireRole()` di setiap controller privat; User yang membuka halaman Staff/Admin mendapat "Akses ditolak" |
| Pencurian kata sandi | `password_hash()` / `password_verify()`; pesan login generik untuk akun salah maupun nonaktif |
| Brute force login | Tabel `login_rate_limits` membatasi percobaan per email dan per IP |
| Session fixation | Session ID diregenerasi setelah login |
| XSS | Semua output melalui `e()` (htmlspecialchars); Content Security Policy `script-src 'self'`, `style-src 'self'` |
| Kebocoran data booking | Cek booking wajib kode **dan** email/telepon yang cocok |
| Overselling | Transaksi + `SELECT … FOR UPDATE` + validasi ulang stok di dalam transaksi |
| Akses file sensitif | `.htaccess` root hanya membuka folder `public/`; `config/`, `app/`, `database/` ditolak; kredensial di `config/database.local.php` yang tidak masuk Git |

## 9. UI/UX

- **Sistem desain** (`docs/perancangan/DESIGN.md`): palet hijau hutan dan krem, judul Lora + teks DM Sans, Bahasa Indonesia dan
  Rupiah di seluruh antarmuka, label status yang mudah dipahami (bukan kode teknis).
- **Responsif**: diuji pada lebar 360–1440 px. Katalog 2 kolom di HP, tabel Staff/Admin berubah menjadi kartu di HP, menu
  publik berupa drawer, foto login/daftar menjadi banner ringkas di HP.
- **Tema terang/gelap** yang benar-benar berfungsi dan tersimpan di browser.
- **Aksesibilitas dasar**: semua kontrol bisa dipakai dengan keyboard (Tab/Enter/Escape), fokus terlihat, label form
  eksplisit, kotak centang sejajar dengan teksnya, teks alternatif gambar, pesan error memakai `role="alert"`, dan semua
  animasi (parallax hero, slider manual) mati saat `prefers-reduced-motion`.
- **Kejujuran informasi**: foto produk berlabel foto contoh di halaman detail, penjelasan gambar di Aturan sewa bagian
  "Foto dan gambar", kontak demo ditandai, tidak ada rating/testimoni/statistik karangan.

### 9.1 Tangkapan layar aplikasi

Tangkapan layar diambil pada 8 Desember 2026 dari salinan lokal aplikasi (kode sama dengan web live) memakai data
contoh. Kode booking, tanggal, dan angka di dalamnya hanya contoh.

**Pengunjung**

![](screenshots/01-beranda.jpg)

*Gambar 1. Beranda: pintasan sewa alat, paket camping, cara sewa, dan cek booking.*

![](screenshots/02-katalog.jpg)

*Gambar 2. Katalog: pilih tanggal sewa, cari perlengkapan, dan filter kategori.*

![](screenshots/03-detail.jpg)

*Gambar 3. Detail produk: pilih tanggal dan jumlah, cek stok nyata dan estimasi biaya.*

![](screenshots/04-login.jpg)

*Gambar 4. Halaman masuk.*

**Penyewa (User)**

![](screenshots/05-checkout.jpg)

*Gambar 5. Checkout langkah 2 dari 3: data penyewa dan ringkasan reservasi.*

![](screenshots/06-pembayaran-simulasi.jpg)

*Gambar 6. Booking berhasil dibuat dengan kode NGG-…; tombol pembayaran simulasi dan batas waktu bayar.*

![](screenshots/07-riwayat-sewa.jpg)

*Gambar 7. Riwayat sewa beserta status booking dan pembayaran.*

![](screenshots/08-kartu-pengambilan.jpg)

*Gambar 8. Kartu pengambilan alat yang bisa dicetak.*

**Staff**

![](screenshots/09-dashboard-staff.jpg)

*Gambar 9. Dashboard Staff: operasional hari ini dan antrean kerja.*

![](screenshots/10-operasional.jpg)

*Gambar 10. Antrean serah-terima pengambilan dan pengembalian.*

**Admin**

![](screenshots/11-dashboard-admin.jpg)

*Gambar 11. Dashboard usaha: gambaran penyewaan dan tren.*

![](screenshots/12-inventaris.jpg)

*Gambar 12. Inventaris alat dan paket beserta stok dan status.*

![](screenshots/13-kelola-artikel.jpg)

*Gambar 13. Kelola artikel: ubah, arsipkan, dan hapus permanen (khusus Admin, hanya artikel draf/arsip).*

![](screenshots/14-audit.jpg)

*Gambar 14. Catatan tindakan petugas (audit).*

**Tampilan HP (lebar 390 px)**

![](screenshots/15-tampilan-hp.jpg)

*Gambar 15. Beranda dan katalog di layar HP.*

## 10. Pengujian

| Jenis | Hasil |
|---|---|
| Checklist QA manual di XAMPP (7–8 Des 2026) | **16/16 PASS**: DB-01, AC-01–AC-11, OPS-01, OPS-02, REP-01, ADM-01 |
| Tes unit dan kontrak (`tests/*-unit.php`, `*contract*.php`) | Semua PASS |
| Smoke test HTTP otomatis (server PHP + curl) | 34/34 dan 34/34 PASS: login dan role guard, CSRF, checkout dan kode booking, stok melebihi batas ditolak, kedaluwarsa, pembayaran, pembatalan, pengambilan/pengembalian, unit hilang, penggantian, profil, akun, audit |
| Pemindaian 56 halaman (Playwright, desktop 1440 px dan HP 390 px, tema terang dan gelap) | Tanpa error JavaScript dan tanpa layout melebar |
| Kompatibilitas database | Skema dan file export diuji impor ke MariaDB 10.11 (setara hosting) |
| Fitur hapus permanen (8 Des 2026) | Kontrak `tests/hapus-permanen-unit.php` 12/12 PASS; uji HTTP 18/18 PASS (hanya Admin, CSRF, wajib konfirmasi, artikel terbit dan kategori berisi produk ditolak, tercatat di audit); dicek manual di XAMPP dan web live |

Rincian langkah dan bukti setiap butir ada di `docs/CATATAN_FINAL_UAS.md` bagian 5 dan 6.

## 11. Deployment

Hosting: **InfinityFree** (gratis, PHP 8.3, MySQL/MariaDB, phpMyAdmin, SSL). Netlify tidak dipakai karena hanya mendukung
situs statis, sedangkan aplikasi ini membutuhkan PHP dan MySQL.

1. **Siapkan database lokal** (XAMPP), lalu jalankan:
   `tools/upgrade-clean-db.php --apply`, `tools/set-demo-accounts.php --apply`, `tools/seed-katalog.php --apply`.
2. **Export** database `nggunung_v2_clean` dari phpMyAdmin lokal (format SQL, tanpa opsi CREATE DATABASE).
3. **Buat akun hosting** dan database di panel InfinityFree (nama `nggunung_v2`, menjadi `if0_xxxxxxxx_nggunung_v2`).
4. **Import** file SQL ke database hosting melalui phpMyAdmin InfinityFree.
5. **Upload** folder `app`, `config`, `database`, `public`, `resources`, serta `.htaccess` dan `index.html` ke `htdocs`.
   File Manager InfinityFree tidak bisa mengekstrak zip, jadi zip diekstrak dengan skrip PHP sekali pakai
   (`ZipArchive`) yang menghapus dirinya sendiri setelah selesai.
6. **Buat** `htdocs/config/database.local.php` berisi host (`sql103.infinityfree.com`), nama database
   (`if0_43641038_nggunung_v2`), username, dan password dari panel hosting (contoh di `config/database.local.example.php`).
7. Buka https://nggunung.infinityfreeapp.com. `.htaccess` root (dengan `index.html` sebagai cadangan) mengarahkan alamat
   utama ke `public/` dan menolak akses ke folder lain (`app/`, `config/`, `database/`).
8. **Verifikasi**: login ketiga akun demo, buka katalog, dan cek halaman Staff/Admin.

Kendala yang ditemui saat deploy dan penyelesaiannya:

| Kendala | Penyelesaian |
|---|---|
| File export XAMPP (MariaDB 10.4) ditolak server baru karena CHECK pada kolom FK ber-CASCADE | `upgrade-clean-db.php` mengubah tiga FK komponen paket menjadi `RESTRICT` sebelum export |
| Penjaga database menolak nama berawalan akun hosting | `Database::isAllowedName()` menerima nama berakhiran `_nggunung_v2` |
| Alamat utama 403 karena pengalih `.htaccess` relatif terhadap path server | Pengalih memakai path folder dari `REQUEST_URI`, ditambah `index.html` cadangan |

## 12. Keterbatasan dan pengembangan lanjutan

Bagian ini mencatat keterbatasan yang **sudah disadari** pada versi UAS beserta rencana perbaikannya. Keterbatasan ini
sengaja tidak dikerjakan menjelang pengumpulan agar aplikasi yang sudah lolos 16/16 uji tetap stabil.

### 12.1 Keterbatasan fitur dan proses bisnis

| Keterbatasan | Dampak | Rencana |
|---|---|---|
| Satu booking hanya untuk **satu jenis alat atau satu paket** (keputusan desain versi pertama) | Menyewa beberapa jenis alat harus lewat paket camping atau beberapa kali checkout | Keranjang sewa multi-alat (lihat 12.3) |
| Pembayaran masih **simulasi** | Tidak ada uang yang diproses | Integrasi payment gateway setelah analisis keamanan tersendiri |
| Belum ada **tabel `payments`** terpisah; waktu bayar tercatat di `booking_events` | Satu booking belum bisa punya beberapa transaksi (bayar, refund, denda) dengan metode dan nomor referensi | Tabel `payments` (jenis, metode, nominal, `paid_at`, referensi) |
| Pembayaran hanya bisa dilakukan akun User | Staff belum bisa mencatat pembayaran tunai penyewa yang datang langsung | Fitur Staff "catat pembayaran tunai" yang memakai tabel `payments` |
| Belum ada pilihan metode bayar dan bukti bayar yang bisa diunduh | Penyewa hanya melihat status di halaman pesanan | Pilihan metode (transfer/QRIS/tunai) dan kwitansi PDF |
| Denda keterlambatan dan deposit belum berlaku | Keterlambatan hanya tercatat, belum dikenai biaya | Aturan denda dan deposit (P2) |
| Foto produk adalah foto contoh, kontak usaha masih kontak demo | Belum mencerminkan inventaris dan usaha sungguhan | Foto inventaris sendiri dan kontak asli |

### 12.2 Keterbatasan teknis

| Keterbatasan | Dampak | Rencana |
|---|---|---|
| Situs sudah bisa dibuka lewat **https**, tetapi alamat **http** belum dialihkan otomatis ke https | Pengunjung yang mengetik http masih mengirim data login tanpa enkripsi | Pengalihan permanen http → https dan cookie `secure` |
| 29 file CSS dimuat terpisah dan dinamai sesuai fase pengerjaan (mis. `phase7b42-detail.css`) | Halaman lebih lambat di hosting gratis; nama file tidak menjelaskan isinya | Gabungkan menjadi 1–2 file dan beri nama sesuai fungsi (`catalog.css`, `auth.css`, …) |
| Beberapa model menulis logika dalam baris yang sangat panjang (`InventoryManager`, `MaintenanceManager`, `CancellationWorkflow`) | Logika benar dan teruji, tetapi sulit dibaca | Pecah menjadi method kecil dengan nama yang menjelaskan tujuannya |
| Urutan migrasi tidak linear (002 usang, digantikan 005) | Instalasi baru harus mengikuti `database/README.md` | Satu file skema konsolidasi untuk instalasi baru |
| Belum ada CI | Tes dijalankan manual | GitHub Actions menjalankan tes unit/kontrak setiap push |
| Hosting gratis punya batas sumber daya dan kadang lambat di kunjungan pertama | Foto bisa muncul terlambat | Optimasi aset (di atas) atau hosting berbayar. Pembatalan booking kedaluwarsa tetap berjalan tanpa cron karena dijalankan saat katalog dibuka (lazy sweep) |

### 12.3 Rancangan keranjang sewa (saran pengembangan)

Saran dari pengguna uji: barang yang dipilih dimasukkan ke **keranjang** terlebih dahulu, bisa dihapus bila tidak jadi,
lalu dipesan sekaligus. Rancangan untuk versi berikutnya:

1. **Tabel baru:** `carts` (milik User, tanggal mulai dan selesai) dan `cart_items` (produk, jumlah). Booking diperluas
   menjadi `bookings` (kepala pesanan) + `booking_items` (rincian alat/paket per baris).
2. **Keranjang tidak menahan stok.** Pengguna bebas menambah, mengubah jumlah, atau menghapus barang. Ketersediaan
   setiap barang ditampilkan untuk tanggal yang dipilih.
3. **Checkout dalam satu transaksi:** semua inventaris terkait dikunci (`FOR UPDATE`) dengan urutan id tetap agar tidak
   terjadi deadlock, stok setiap barang divalidasi ulang, lalu satu booking dengan banyak `booking_items` dan alokasinya
   dibuat sekaligus. Bila satu barang tidak tersedia, seluruh checkout dibatalkan dan pengguna diminta menyesuaikan
   keranjang.
4. **Penyesuaian operasional:** pengambilan dan pengembalian tetap sekaligus per booking, tetapi catatan rusak/hilang,
   perawatan, dan refund dihitung per baris `booking_items`.
5. **Pengujian ulang** seluruh checklist QA, terutama anti-overselling dengan banyak barang dan dua pengguna bersamaan.

Rencana lain (P2): ekspor laporan CSV, notifikasi email, dan kalender ketersediaan yang lebih kaya.
