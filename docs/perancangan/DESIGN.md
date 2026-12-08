# DESIGN.md \| Nggunung.id V2

> **Status:** Design direction v1.5, diselaraskan dengan Anti-Slop core
> dan standar Seamless UX yang disetujui pengguna; prototype untuk tinjauan, bukan UI produksi teruji.  
> **Produk:** Nggunung.id, persewaan alat camping.  
> **Tagline:** Sewa Alat Camping, Siap Nanjak.  
> **Dokumen bisnis:** [`ANALISIS_KEBUTUHAN.md`](ANALISIS_KEBUTUHAN.md)

## 1. Design Read: arah visual sebelum membuat UI

**Nama arah:** Outdoor Editorial / Field Notes, dengan karakter Refined Outdoor.

Nggunung.id harus terasa seperti katalog persewaan perlengkapan
pendakian yang dikelola dengan teliti, bukan landing page SaaS generik.
Konten utamanya adalah perlengkapan, ketersediaan, harga sewa, tanggal,
dan kepastian langkah pemesanan.

**Karakter:** tenang, membumi, praktis, hangat, tepercaya, sedikit
editorial.  
**Satu kalimat visual:** katalog peralatan outdoor dengan komposisi foto
yang kuat, nuansa Forest Green dan Cream, nomor indeks layaknya catatan
perjalanan, dan hierarki informasi yang tegas.

**Asal keputusan:** Forest Green + Cream, gaya minimalis modern, katalog
dengan filter samping, dan keselarasan halaman publik hingga dashboard
berasal dari arahan proyek yang telah diberikan pengguna.
`Outdoor Editorial / Field Notes` tetap menjadi bahasa visual. Karakter
Refined Outdoor dan pasangan Lora + DM Sans telah disetujui pengguna;
aksen Trail dan token dark theme dipertahankan. Tinjau hasil render font
dan komposisi akhir melalui prototype.

**Dials Anti-Slop (keputusan desain kita, bukan default repository):**

- `ENERGY = 2/3` (Balanced): tenang tetapi tidak hambar; foto utama dan
  headline menjadi fokus yang jelas.
- `RHYTHM = 2/3` (Balanced): ritme section konsisten dengan beberapa
  perubahan komposisi mengikuti kebutuhan konten.
- `MOTION = 1/3` (Calm): transisi singkat untuk feedback dan orientasi;
  tanpa motion dekoratif.

**Design Read wajib sebelum tiap halaman:** tentukan audiens, pekerjaan
utama pengguna, satu fokus layar, konten nyata yang tersedia, alasan
pola layout, serta tindakan yang harus berhasil. Deklarasikan:
`Reading this as: <jenis halaman> for <audiens>, in Outdoor Editorial / Field Notes visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.`

## 2. Prinsip produk yang memandu desain

1.  **Product first.** Foto, spesifikasi, harga, dan stok lebih penting
    daripada dekorasi.
2.  **Date first.** Ketersediaan adalah fungsi tanggal. Pemilihan
    tanggal harus terlihat dan konsisten di katalog, detail, dan
    checkout.
3.  **Clarity over spectacle.** Pesan status booking dan risiko gagal
    stok harus mudah dipahami.
4.  **Field-notes identity.** Gunakan indeks ringan, pemisah tipis, dan
    teks mikro yang berguna seperti "Perlengkapan 01 / 08". Jangan
    membuat latar grid atau peta topografi dekoratif.
5.  **Same family, different jobs.** Halaman publik terasa editorial;
    dashboard lebih padat data, tetapi memakai tipografi, warna,
    spacing, dan bahasa yang sama.
6.  **Never fabricate trust.** Tidak membuat ulasan, foto pelanggan,
    angka penyewa, rating, sponsor, atau klaim keamanan tanpa data.
7.  **Seamless UX.** Pertahankan konteks antarhalaman, kurangi input
    berulang, berikan feedback yang jelas, dan bantu pengguna
    memulihkan kesalahan tanpa mengabaikan validasi dan keamanan.
    Standar detail dan kriteria penerimaan ada pada Bagian 15.

## 3. Sistem warna dan tema

Palet identitas Nggunung.id dibatasi pada **Forest Green + Cream**
sebagai dua warna inti, **Moss** sebagai warna pendukung yang masih satu
keluarga natural, dan **Trail** sebagai satu aksen. Warna netral untuk
permukaan/teks serta warna status semantik dipakai hanya sesuai
fungsinya, bukan sebagai warna dekoratif tambahan.

### 3.1 Light theme

Light theme menjadi tampilan awal karena paling dekat dengan identitas
katalog outdoor yang hangat, terbuka, dan mudah dibaca.

| Token        | HEX       | Pemakaian                                 | Alasan                                          |
|--------------|-----------|-------------------------------------------|-------------------------------------------------|
| `forest-900` | `#163C31` | Teks utama, navigasi gelap, tombol primer | Identitas outdoor dan kontras kuat              |
| `cream-100`  | `#F6F4EA` | Latar utama                               | Hangat dan tidak klinis                         |
| `moss-100`   | `#E7ECE3` | Panel lembut dan pilihan aktif            | Pendukung natural, tidak menjadi aksen berulang |
| `trail-700`  | `#A44927` | Satu aksen untuk link/aksi penting        | Nuansa tanah dan titik fokus                    |
| `paper-50`   | `#FAF9F4` | Surface kartu dan field                   | Netral hangat                                   |
| `slate-600`  | `#526458` | Teks sekunder                             | Keterbacaan pada latar terang                   |
| `divider`    | `#D7DED4` | Border dan pemisah                        | Struktur visual halus                           |
| `danger-700` | `#A43729` | Status error/pembatalan dengan label teks | Status semantik, bukan aksen dekoratif          |

### 3.2 Dark theme

Dark theme tersedia melalui toggle yang benar-benar berfungsi. Tema
gelap tetap memakai identitas Forest Green, bukan palet neon atau
hitam-biru generik.

| Token            | HEX       | Pemakaian                                 |
|------------------|-----------|-------------------------------------------|
| `forest-bg`      | `#101A16` | Latar halaman                             |
| `forest-surface` | `#17251F` | Surface kartu, form, panel                |
| `forest-raised`  | `#20342B` | Surface bertingkat, menu, panel terpilih  |
| `cream-text`     | `#F2F0E6` | Teks utama                                |
| `cream-muted`    | `#B6C2B8` | Teks sekunder                             |
| `forest-divider` | `#34483D` | Border dan pemisah                        |
| `trail-dark`     | `#D47B52` | Aksen Trail pada latar gelap              |
| `danger-dark`    | `#FF9A8F` | Status error/pembatalan dengan label teks |

Warna status success, warning, danger, dan info boleh menggunakan token
semantik terpisah, dengan kontras yang diuji pada kedua tema. Warna
status tidak boleh dipakai sebagai dekorasi.

### 3.3 Aturan toggle tema

- Sediakan kontrol tema yang dapat ditemukan di header publik dan area
  akun/dashboard.
- Label aksesibel menyebut tindakan berikutnya, misalnya
  `Aktifkan tema gelap` atau `Aktifkan tema terang`; jangan hanya
  mengandalkan ikon.
- Toggle bekerja dengan mouse, keyboard, dan teknologi bantu; fokus
  terlihat dan target sentuh memadai.
- Pilihan pengguna disimpan di `localStorage` untuk guest maupun user
  agar tetap sama setelah reload. Jangan menyimpan data sensitif di
  sana.
- Jika belum ada pilihan tersimpan, gunakan **light theme** sebagai
  default brand.
- Perubahan tema tidak boleh mengubah struktur, menghilangkan informasi,
  merusak grafik, atau membuat kontrol tidak terbaca.
- Semua komponen, overlay, tabel, chart, empty/error/loading state, dan
  gambar dengan teks overlay harus diperiksa dalam kedua tema.
- Hormati `prefers-reduced-motion`; perubahan tema tidak memerlukan
  animasi besar.

### 3.4 Kontras rancangan awal

Pasangan berikut dihitung sebagai pemeriksaan awal, bukan pengganti
audit kontras pada setiap komponen aktual:

- Light: `forest-900` pada `cream-100` sekitar **11.04:1**.
- Light: `slate-600` pada `cream-100` sekitar **5.73:1**.
- Light: `trail-700` pada `cream-100` sekitar **5.35:1**.
- Dark: `cream-text` pada `forest-bg` sekitar **15.56:1**.
- Dark: `cream-muted` pada `forest-surface` sekitar **8.63:1**.
- Dark: `trail-dark` pada `forest-surface` sekitar **5.11:1**.

Tetap uji teks kecil, tombol, hover, focus, disabled, badge, grafik, dan
border pada implementasi final.

### 3.5 Contoh token CSS

``` css
:root,
[data-theme="light"] {
  color-scheme: light;
  --color-bg: #f6f4ea;
  --color-surface: #faf9f4;
  --color-surface-muted: #e7ece3;
  --color-text: #163c31;
  --color-muted: #526458;
  --color-accent: #a44927;
  --color-border: #d7ded4;
  --color-danger: #a43729;
}

[data-theme="dark"] {
  color-scheme: dark;
  --color-bg: #101a16;
  --color-surface: #17251f;
  --color-surface-muted: #20342b;
  --color-text: #f2f0e6;
  --color-muted: #b6c2b8;
  --color-accent: #d47b52;
  --color-border: #34483d;
  --color-danger: #ff9a8f;
}

:root {
  --radius-field: 8px;
  --radius-card: 12px;
  --radius-panel: 16px;
  --content-width: 1200px;
}
```

Implementasi dapat menggunakan `data-theme` pada elemen `<html>`. Simpan
preferensi hanya setelah pengguna mengubah tema; saat belum ada
preferensi, gunakan light theme.

## 4. Tipografi

**Pilihan desain:** `Lora` (display editorial terbatas),
`DM Sans` (UI, navigasi, form, tabel). Jika font tidak bisa
diunduh atau tidak sesuai lisensi, gunakan fallback yang aman tanpa
merusak layout.

- `Lora`: headline berkarakter untuk beranda dan section naratif,
  bukan data dashboard atau tiap label.
- `DM Sans`: jelas dalam bahasa Indonesia, cocok untuk form
  tanggal, harga, filter, status, dan tabel.
- H1 desktop: sekitar 52-64 px; H1 ponsel: 34-40 px; line-height rapat
  namun tidak memotong ascender/descender.
- H2 desktop: 32-40 px; mobile: 26-30 px. Body: 16 px, line-height 1.55
  sampai 1.7. Label form minimal 14 px.
- Harga menggunakan angka tabular bila tersedia. Jangan menaruh
  monospace besar, uppercase tracked labels, atau efek teks hanya untuk
  gaya.

## 5. Layout dan skala

**Kontainer:** maksimum 1200 px; padding samping 20 px pada mobile, 32
px tablet, dan 40 px desktop. Gunakan grid fleksibel, bukan lebar tetap
yang memaksa overflow.

**Breakpoints pengujian:** 360, 390, 768, 1024, 1440 px. Breakpoint
implementasi boleh memakai Tailwind standar bila hasil reflow sesuai.

**Spacing dasar:** 4, 8, 12, 16, 24, 32, 48, 64, 88 px. Variasi harus
mengikuti kepadatan konten, bukan semua section wajib 80 px.

**Border:** gunakan separator tipis pada katalog dan tabel; radius
8/12/16 sesuai konteks. Jangan semua elemen berbentuk pill. Bayangan
hanya untuk overlay seperti dropdown atau modal, bukan setiap kartu.

**Motif identitas:** nomor indeks katalog dan penanda langkah sewa,
contohnya `01 / Pilih Perlengkapan`, digunakan sebagai orientasi proses.
Tidak boleh berubah menjadi ornamen berulang di setiap sudut.

## 6. Fotografi, gambar, dan ikon

- Fokus foto pada produk camping nyata, detail bahan, tekstur, dan
  situasi penggunaan outdoor yang masuk akal.
- Hero boleh memakai satu foto editorial outdoor yang hak pakainya
  jelas. Headline harus tetap terbaca melalui penempatan teks, bukan
  gradient besar otomatis.
- Rasio foto produk konsisten `4:3` pada katalog; crop mengikuti bentuk
  alat agar tidak memotong fungsi penting.
- Gambar produk wajib menggunakan aset pemilik/berlisensi atau
  placeholder berlabel. Jangan membuat foto yang seolah merupakan
  inventaris nyata bila produk belum diverifikasi.
- Gambar suasana (hero, banner paket, panel login/daftar, panel samping
  akun/checkout/cek booking) tidak diberi label di atas gambar. Penjelasan
  sifat gambar dicatat sekali di halaman Aturan sewa, bagian
  "04 / Foto dan gambar" (`aturan-sewa#foto`).
  Label "Foto contoh produk sejenis" beserta keterangannya di halaman
  detail produk dan kredit lisensi (`config/photo_credits.php`) tetap
  wajib. Kartu katalog/Beranda tidak memberi lencana "Foto contoh"
  (sudah tercakup keterangan di halaman detail dan Aturan sewa); lencana "Ilustrasi, bukan foto barang"
  tetap tampil untuk produk tanpa foto.
- Kartu paket menampilkan mozaik 3 foto komponen (termahal dulu), jumlah
  alat, isi paket, dan selisih "Hemat Rp…/hari" yang dihitung dari harga
  komponen di database, bukan angka karangan.
- Ikon hanya untuk tindakan yang membutuhkan pemindaian cepat: tanggal,
  filter, lokasi pengambilan, kuantitas, status. Gunakan style garis
  tunggal konsisten; jangan menempel ikon pada semua judul.
- Semua gambar memiliki `alt` bermakna atau `alt=""` bila dekoratif.
  Dimensi ruang gambar harus dicadangkan untuk menghindari layout shift.

## 7. Arsitektur navigasi

### Publik (hanya tampil setelah route benar-benar tersedia)

`Beranda | Sewa Perlengkapan | Paket Camping | Panduan & Artikel | Cek Booking`  
Aksi kanan: `Masuk` (pendaftaran tersedia pada halaman login produksi),
atau menu akun jika pengguna login.

Footer berisi kontak nyata, alamat pengambilan nyata bila tersedia,
aturan sewa, serta tautan halaman yang sudah dibangun. Jangan membuat
tautan placeholder yang tampak aktif.

### User

`Beranda | Katalog | Riwayat Sewa | Profil` dan tombol Keluar. Status
booking dapat ditemukan dari Riwayat dan Cek Booking.

### Staff

`Ringkasan | Booking | Pembatalan | Pengembalian | Stok` hanya setelah
modul terkait benar-benar berfungsi.

### Admin

`Ringkasan | Booking | Inventaris | Produk & Paket | Kategori | Artikel | Pengguna Internal | Laporan`
hanya sesuai route dan izin yang sudah diimplementasikan.

## 8. Spesifikasi per halaman

### 8.1 Beranda publik

**Fokus utama:** orang dapat menentukan tanggal dan menemukan
perlengkapan yang tersedia. Functional Landing Page dengan karakter
Refined Outdoor; beranda adaptif untuk Guest dan User (lihat Bagian 17).

- Header sederhana, posisi CTA jelas, tanpa tombol/tulisan promosi
  mengambang.
- Hero: satu foto autentik/placeholder berlabel dan headline spesifik
  seperti **"Perlengkapan untuk perjalanan berikutnya."**; subjudul
  menjelaskan bahwa pengguna bisa memilih tanggal sewa dan melihat
  ketersediaan.
- Form pencarian tanggal dan tombol **"Cek Ketersediaan"** langsung
  terhubung ke katalog yang terfilter. Gunakan opsi B (Date First): judul
  "Kapan kamu berangkat?", dua field tanggal, durasi inklusif otomatis,
  CTA, dan keterangan bahwa cek stok tidak memerlukan akun. Login wajib
  saat melanjutkan checkout, bukan saat melihat ketersediaan.
- Bagian "Pilihan perlengkapan" menggunakan produk database, bukan kartu
  promo generik.
- "Cara sewa" sesuai langkah nyata, jumlah langkah mengikuti proses dan
  tidak dipaksa selalu tiga.
- Panduan persiapan naik gunung berisi artikel nyata; bantuan dan kontak
  di bagian akhir.
- Tidak ada "10.000 pendaki percaya", rating bintang, testimonial, atau
  logo partner kecuali terbukti.

### 8.2 Katalog

**Fokus utama:** membandingkan alat yang memang dapat disewa pada
tanggal tertentu.

- Desktop: sidebar filter kurang lebih 250 px; area hasil grid 2 sampai
  3 kolom bergantung ruang dan densitas konten.
- Mobile: filter menjadi panel/drawer dengan judul, opsi
  keyboard-friendly, tombol Terapkan/Reset, penutup yang dapat diakses
  dengan Escape.
- Toolbar: tanggal mulai/selesai, hasil pencarian, pengurutan, reset.
  Gunakan opsi C (Compact) dengan judul "Rencana sewamu", rentang tanggal
  yang diwarisi, durasi otomatis dan tombol "Terapkan tanggal". Pada
  ponsel, susun field dan tombol mengikuti ruang yang tersedia; jangan
  menghilangkan label atau kontrol demi kepadatan.
- Kartu: foto 4:3, nama alat, kapasitas/informasi singkat, harga per
  hari, status tersedia atau stok habis, CTA **"Lihat Detail"** atau
  **"Sewa Sekarang"** bila syarat tanggal terpenuhi.
- Produk stok kosong tetap tampil dengan status jelas dan aksi pemesanan
  disabled yang dijelaskan.
- Empty state: "Belum ada perlengkapan yang cocok. Ubah tanggal atau
  filter." dengan aksi reset filter.

### 8.3 Detail produk

**Fokus utama:** keputusan sewa dengan informasi cukup.

- Galeri foto produk di kiri/atas, rincian harga dan form tanggal + qty
  di kanan/bawah.
- Deskripsi manfaat, spesifikasi nyata, isi paket jika tipe paket,
  aturan pengambilan dan pengembalian.
- Komponen sticky ringkasan boleh dipakai pada desktop selama tidak
  menutupi konten; mobile tetap nyaman tanpa sticky CTA menutupi input.
- Info stok dan harga dihitung ulang setelah tanggal/qty berubah; selalu
  divalidasi di server saat checkout.

### 8.4 Checkout dan konfirmasi

**Fokus utama:** menyelesaikan booking tanpa salah tanggal atau biaya.

- Form tanggal, jumlah, nama kontak, email, telepon dan ringkasan biaya
  yang terbaca.
- Penjelasan bahwa pembayaran adalah **simulasi** dan penahanan stok
  berlangsung maksimal 30 menit.
- Kesalahan muncul dekat field; error stok menjelaskan tindakan yang
  dapat dilakukan.
- Loading dan disabled state saat submit, pencegahan klik ganda.
- Setelah berhasil, tampil kode booking, status, batas waktu pembayaran
  simulasi, dan tombol yang benar-benar berfungsi.
- Jangan menganggap status pending sebagai booking confirmed.

### 8.5 Cek booking dan riwayat

- Form kode booking plus email/telepon; hindari pesan yang mengungkap
  keberadaan pesanan saat kredensial tidak cocok.
- Status divisualisasikan dengan teks + warna + progress step relevan:
  Pending, Confirmed, Sedang Dipinjam, Selesai, Dibatalkan.
- Kartu pengambilan hanya bila confirmed dan datanya memang tersedia; QR
  dummy harus dilabeli sebagai demonstrasi.
- Pengajuan pembatalan memiliki konfirmasi, alasan, feedback dan status
  menunggu keputusan.

### 8.6 Dashboard Staff dan Admin

**Fokus utama:** menemukan pesanan yang memerlukan tindakan dan
menghindari kesalahan operasional.

- Sidebar gelap Forest Green di desktop, navigasi ringkas; mobile
  berubah menjadi navigasi yang dapat dibuka dan ditutup dengan
  keyboard.
- Ringkasan di atas: booking aktif, menunggu tindakan, pengembalian
  mendatang, stok dipakai. Semua angka berasal dari database dan
  memiliki definisi + periode.
- Area utama menekankan tabel booking yang perlu ditindaklanjuti; grafik
  tidak mendominasi pekerjaan operasional.
- Tabel: pencarian/filter, kolom yang prioritas, pagination, state
  kosong, konfirmasi aksi berisiko, indikator loading/error.
- Grafik laporan Admin: tren penyewaan, pembatalan, penggunaan
  inventaris dengan legenda dan label periode; jangan gunakan dummy data
  tanpa label.
- Gunakan status teks disertai warna. Tidak mengandalkan warna sebagai
  satu-satunya petunjuk.
- Staff tidak melihat manajemen akun internal jika tidak diizinkan.

### 8.7 Artikel dan bantuan

- Tampilan artikel editorial: kolom baca cukup sempit, judul kuat,
  gambar relevan, subjudul terstruktur, dan metadata hanya bila nyata.
- Topik awal: tips memilih tenda, checklist perlengkapan camping, dan
  cara merawat alat sewa.
- Kontak memuat data nyata; jika belum tersedia, tampilkan placeholder
  jelas dalam versi pengembangan dan sembunyikan saat produksi.

## 9. Komponen dan keadaan wajib

| Komponen       | State yang harus dirancang                                                         |
|----------------|------------------------------------------------------------------------------------|
| Button         | Default, hover, focus-visible, active, disabled, loading                           |
| Field/date/qty | Default, focus, error, helper, disabled, valid                                     |
| Product card   | Available, unavailable, loading, image fallback                                    |
| Filter         | Belum dipilih, aktif, kosong, reset, panel mobile                                  |
| Booking status | Pending, confirmed, ongoing, completed, cancelled, cancellation pending            |
| Table          | Berisi data, tidak ada data, gagal memuat, halaman selanjutnya                     |
| Dialog         | Terbuka, konfirmasi, batal, Escape, fokus kembali ke pemicu                        |
| Theme toggle   | Light, dark, fokus keyboard, label aksesibel, preferensi tersimpan, pemuatan ulang |
| Feedback       | Success, warning, error, info dengan bahasa Indonesia yang spesifik                |

**Standar interaksi:** setiap elemen interaktif punya fungsi nyata,
label aksesibel, feedback, fokus keyboard terlihat, dan area sentuh
minimal 44 x 44 px. Tidak ada hover-only information yang penting.

## 10. Bahasa dan microcopy

**Voice:** lugas, membantu, dekat dengan aktivitas pendakian, tidak
berlebihan. Pilih informasi konkret daripada slogan bombastis.

| Situasi     | Microcopy yang diinginkan                 | Hindari                                    |
|-------------|-------------------------------------------|--------------------------------------------|
| Katalog     | `Cari perlengkapan untuk tanggal sewamu`  | `Temukan pengalaman revolusioner`          |
| CTA         | `Cek Ketersediaan`                        | `Get Started`                              |
| Stok habis  | `Stok tidak tersedia pada tanggal ini`    | `Oops! Something went wrong`               |
| Checkout    | `Stok disimpan sementara selama 30 menit` | `Booking dijamin aman 100%`                |
| Validasi    | `Jumlah melebihi 3 unit yang tersedia`    | `Input invalid`                            |
| Empty state | `Belum ada booking pada periode ini`      | Angka dan grafik buatan                    |
| Pembatalan  | `Permintaan pembatalan sedang ditinjau`   | `Pembatalan berhasil` saat belum disetujui |

Gunakan format Rupiah, status, tanggal, dan istilah secara konsisten di
seluruh halaman.

## 11. Motion dan responsivitas

- Durasi transisi feedback sekitar 120-180 ms; gunakan hanya untuk
  hover, panel, dan perubahan status yang membantu orientasi.
- Jangan menggunakan scroll reveal pada seluruh section, parallax
  dekoratif, floating blobs, bounce tombol, atau animasi tanpa tujuan.
- Pengecualian yang disetujui (paket final UAS): satu efek parallax
  ringan hanya pada gambar hero Beranda (`assets/js/hero-parallax.js`),
  bergerak 18% dari jarak scroll, khusus desktop (> 800 px), tanpa
  library, dan otomatis mati saat `prefers-reduced-motion: reduce`.
  Section lain tetap statis.
- Pengecualian kedua: deretan "Perlengkapan untuk langkah berikutnya"
  di Beranda (8 kartu) digeser **manual** lewat tombol panah, swipe, atau
  keyboard (`assets/js/home-rail.js`, CSS scroll-snap). Tidak ada autoplay.
  Zoom foto saat hover 4% dalam 180 ms; keduanya mati saat
  `prefers-reduced-motion: reduce`.
- Hormati `prefers-reduced-motion: reduce` dan hindari animasi yang
  mengganggu.
- Pastikan 360 px tidak overflow; grid katalog menjadi satu kolom,
  sidebar filter menjadi panel, tabel operasional beralih ke kolom
  prioritas/kartu ringkas atau scroll terlokalisasi dan berlabel jika
  perlu.
- Header menu mobile dapat digunakan dengan Tab, Enter, dan Escape.
  Modal mengelola fokus.
- Form checkout dan harga tetap terbaca meski pengguna memperbesar zoom
  hingga 200%.
- Uji setiap halaman dan komponen pada light serta dark theme, termasuk
  menu, modal, tabel, chart, status, loading, empty, error, dan disabled
  state.
- Perubahan tema harus mempertahankan posisi/struktur konten dan tidak
  menimbulkan flash tema yang salah saat halaman dimuat.

## 12. Instruksi Anti-Slop untuk pengerjaan

Rujukan normatif: repository resmi
<https://github.com/miqdadbadjuber/anti-slop> dan file `antislop.md`
dari rilis yang sama dengan skill yang dipilih.

- **Mode sesi saat blueprint ini diselaraskan:** `DURING` dipilih
  eksplisit oleh pengguna sebagai `session override`. Ini bukan
  preferensi global yang otomatis tersimpan untuk semua sesi berikutnya.
- Pada sesi berikutnya, ikuti urutan resolusi mode resmi dari
  `antislop.md`: instruksi eksplisit pada sesi, lalu preferensi global
  yang benar-benar dapat dibaca, lalu tanyakan `DURING` atau `AFTER`
  jika belum terselesaikan.
- Gunakan skill `antislop-ui`, `antislop-copywriting`, `antislop-human`,
  `antislop-layoutmobile`, dan `antislop-code` sesuai tugas **hanya
  setelah folder skill dari rilis yang sama benar-benar tersedia**.
- Jika `antislop.md` atau salah satu `SKILL.md` belum ada di
  proyek/rujukan percakapan, laporkan sebagai belum tersedia. Jangan
  mengaku skill telah terpasang atau aktif.
- Sebelum tiap halaman UI dibuat, lakukan Design Read dengan format:
  `Reading this as: <jenis halaman> for <audiens>, in <bahasa visual>, dial ENERGY 2 / RHYTHM 2 / MOTION 1.`
- Setiap teknik visual harus lolos Purpose-Gate: tuliskan alasan satu
  baris untuk keputusan besar tentang warna, layout, tipografi, spacing,
  kartu, foto, ikon, dan motion.
- Jalankan proses During ketika membangun, kemudian jalankan Delivery
  Gate resmi sebelum menyatakan hasil siap. Delivery Gate harus
  melaporkan PASS/FAIL untuk Hard Gate, Purpose-Gate, Liveliness, serta
  Craftsmanship & Quality Locks.
- Jika ada konflik antara arahan brand yang disetujui dan aturan
  Anti-Slop, identifikasi aturan yang terkait dan minta keputusan
  pengguna. Jangan mengubah arahan brand diam-diam.
- Jangan menyatakan uji browser, keyboard, kontras, responsivitas, atau
  fungsional lulus bila pengujian belum benar-benar dilakukan.

### Checklist sebelum setiap halaman diserahkan

- Navigasi, tombol, formulir, dan tautan punya tujuan/aksi yang nyata.
- Tidak ada konten pemasaran, statistik, rating, testimoni, atau klaim
  keamanan fiktif.
- Fokus halaman, penggunaan ruang putih, tipografi, foto, dan motion
  punya alasan.
- Mobile 360/390 px, tablet 768 px, dan desktop 1440 px dicek.
- Light dan dark theme diuji; kontras, keyboard, label, fokus, target
  sentuh, dan reduced motion dicek.
- Loading, empty, error, success, dan disabled state yang relevan
  tersedia.
- Screenshot disandingkan dengan spesifikasi `DESIGN.md`, bukan hanya
  dinilai "bagus".
- Pengujian klik dan fungsi benar-benar dijalankan. Kalau belum,
  laporkan **belum diuji**, bukan PASS.
- Uji kesinambungan perjalanan pengguna yang melibatkan halaman ini
  berdasarkan kriteria UX-01 sampai UX-12 pada Bagian 15.
- Laporkan hasil Delivery Gate resmi Anti-Slop setelah UI
  diimplementasikan dan diuji.

## 13. Definition of Done (untuk desain)

Satu layar siap ditinjau bila struktur mengikuti tujuan halaman, konten
dapat diverifikasi, komponen memakai design tokens, keadaan interaksi
lengkap, light/dark theme konsisten, dan keputusan visual utama
didokumentasikan. Satu layar siap digunakan bila pengujian fungsional,
kedua tema, responsif, keyboard, kontras, dan keamanan yang relevan
berhasil. Delivery Gate resmi harus disertakan sebagai laporan
PASS/FAIL. **Dokumen ini sendiri belum menyatakan desain atau website
lulus pengujian.**

## 14. Catatan keputusan yang belum final

- Foto hero, identitas logo, dan foto produk final menunggu aset
  nyata/izin penggunaan.
- Alamat/titik pengambilan, jam operasional, dan kontak bisnis menunggu
  data yang pasti.
- Light/dark toggle sudah menjadi persyaratan desain; kedua tema dan
  preferensinya harus diuji di browser lokal.
- Font perlu diuji dalam browser lokal dan fallback offline.
- Tanggal sewa, durasi dan cara menghitung total biaya harus dipastikan
  pada implementasi dan pengujian.
- Tampilan visual final perlu dikonfirmasi melalui mockup atau
  screenshot hasil coding, bukan hanya teks spesifikasi.


## 15. Seamless UX: standar pengalaman lintas halaman

**Status:** disetujui pengguna sebagai standar wajib MVP; belum diimplementasikan
atau diuji. Mendampingi Anti-Slop DURING, bukan skill Anti-Slop baru dan bukan
pengganti Delivery Gate. Human-centered design, mobile-first dan target WCAG
2.2 AA tetap menjadi dasar. Identitas visual, dials dan teknologi pada dokumen
ini tidak berubah.

### 15.1 Prinsip interaksi

- **Kesinambungan konteks.** Tanggal, produk, kuantitas, pencarian, filter,
  pengurutan dan halaman hasil dipertahankan sesuai kebutuhan perjalanan.
  Pengguna boleh mengubah atau mereset pilihan secara sadar.
- **Minim pengulangan.** Isian yang sudah valid digunakan kembali. Setelah
  login dari checkout, pengguna kembali ke checkout dengan konteks semula.
  Login biasa tetap mengikuti redirect berdasarkan role.
- **Transparansi.** Tampilkan harga harian, durasi inklusif, kuantitas, total,
  stok berdasarkan tanggal, status booking, serta tindakan berikutnya.
  Jangan menyatakan stok terjamin sebelum transaksi berhasil.
- **Feedback dan pemulihan.** Pertahankan input non-sensitif ketika validasi
  gagal; tampilkan kesalahan spesifik di dekat field, ringkasan bila perlu,
  dan tindakan pemulihan. Jangan menghapus pilihan saat terjadi error.
- **Interaksi konsisten.** Nama menu, CTA, format Rupiah, tanggal WIB,
  label status, fokus, komponen dan tema konsisten lintas halaman.
  Motion hanya untuk feedback/orientasi, sesuai MOTION 1 dan reduced motion.
- **Keamanan tetap wajib.** Kurangi friksi yang tidak diperlukan, bukan
  validasi stok, pemeriksaan identitas, otorisasi, CSRF, atau konfirmasi
  tindakan berisiko. Data dari klien bukan sumber kebenaran transaksi.

### 15.2 Perjalanan pengguna menurut role

| Role / alur | Perilaku yang diwajibkan |
|---|---|
| Guest: Beranda > Katalog | Form tanggal membawa rentang pilihan ke katalog; hasil dan status stok jelas. Jika tanggal belum lengkap, jangan tampilkan stok seolah sudah terverifikasi. |
| Guest/User: Katalog > Detail > Kembali | Tanggal tetap terbawa; pilihan filter, pencarian, urutan dan posisi daftar dipulihkan sejauh relevan saat kembali. Produk habis tetap dapat dilihat dengan aksi sewa disabled yang dijelaskan. |
| Guest: Detail > Login > Checkout | Simpan intent booking di session server; setelah login User, kembali ke checkout yang valid dengan produk, tanggal dan qty sebelumnya. Validasi ulang semua data dan stok; jangan meneruskan User ke route privat role lain. |
| User: Detail > Checkout | Harga harian, durasi inklusif 1-30 hari, qty 1-10, dan total konsisten. Satu booking hanya satu alat atau paket. Jelaskan pengambilan/pengembalian dan pembayaran simulasi sebelum submit. |
| User: Submit > Konfirmasi | Tampilkan loading, cegah klik ganda dan booking ganda di server, tampilkan kode booking serta langkah berikutnya hanya setelah transaksi tersimpan. Kode, status dan timer mengikuti data server. |
| User: Pembayaran > Riwayat | Pending unpaid maksimal 30 menit; jangan menampilkan status confirmed sebelum proses simulasi sah. Jika expired, jelaskan stok dilepas sesuai penanganan expired dan sediakan jalur memesan kembali dengan revalidasi, bukan mengaktifkan booking lama. |
| Guest/User: Cek booking | Kode dan email/telepon diverifikasi; pesan gagal tidak membocorkan keberadaan transaksi. Status, informasi pengambilan yang berhak dilihat dan langkah berikutnya jelas. |
| User: Pengajuan pembatalan | Konfirmasi alasan, tampilkan feedback, pertahankan status menunggu tinjauan; jangan mengklaim stok dilepas atau refund selesai sebelum tindakan sah. |
| Staff: Booking > Serah-terima > Pengembalian | Tampilkan pesanan perlu tindakan, pertahankan filter saat kembali, dan tampilkan aksi menurut status serta izin. Verifikasi seluruh unit sekaligus, catat kondisi, lalu lepaskan alokasi secara transaksional dan masukkan unit rusak ke perawatan. |
| Admin: Ringkasan > Inventaris/Laporan | Periode dan filter relevan tetap konsisten; status stok, metrik dan definisinya berasal dari data nyata. Sediakan empty/error state dan aksi kembali yang jelas. |

### 15.3 Ketentuan bisnis yang diperlihatkan tanpa friksi tambahan

- Durasi sewa inklusif: tanggal selesai dikurangi tanggal mulai ditambah
  satu hari. Total = tarif harian x qty x durasi. Tidak ada deposit atau
  denda otomatis di MVP; keduanya tetap P2.
- Jam operasional 08.00-17.00 WIB; pengembalian hari terakhir maksimal
  pukul 17.00 WIB. Toleransi 1 jam hingga pukul 18.00 WIB dengan janji
  khusus bersama Staff untuk penerimaan setelah tutup. Kebijakan penerimaan
  setelah pukul 18.00 belum ditetapkan.
- Ketersediaan memperhitungkan alokasi pada tanggal yang overlap,
  inventaris perawatan, serta paket mandiri atau paket dengan batas
  kapasitas dan komponen. Stok yang sedang dipinjam tidak boleh dilepas
  otomatis hanya karena tanggal akhir lewat.
- Pengembalian seluruh unit dalam satu booking dilakukan sekaligus dan
  diverifikasi Staff. Barang rusak tidak tersedia sampai diperiksa ulang
  dan dinyatakan layak. Tidak ada perubahan alur bisnis akibat standar UX.

### 15.4 Penyimpanan konteks dan pemulihan

- Gunakan parameter URL tervalidasi untuk pencarian publik, tanggal,
  filter, sort dan pagination agar tombol Back/Forward dan reload masuk
  akal. Jangan memasukkan kontak, kredensial, token, atau data privat
  booking di URL.
- Gunakan PHP session untuk intent checkout dan pemulihan form yang
  diperlukan. Redirect pascalogin harus dibatasi pada tujuan internal
  yang diizinkan untuk role terkait. Bersihkan intent yang sudah selesai,
  kedaluwarsa atau dibatalkan; hapus konteks privat saat logout.
- Jangan menyimpan data sensitif atau otoritas harga, stok dan status
  booking pada localStorage. Preferensi tema menggunakan localStorage
  sesuai Bagian 3.3.
- Untuk kegagalan jaringan atau server, tampilkan keadaan gagal dan opsi
  mencoba kembali yang aman. Bila hasil submit belum diketahui, periksa
  hasil transaksi sebelum mencoba membuat booking baru. Terapkan
  idempotensi di server, bukan hanya disable tombol.
- Bila harga atau stok berubah, jelaskan perubahan, pertahankan pilihan
  yang masih valid, dan minta pengguna meninjau biaya/jumlah terbaru
  sebelum konfirmasi. Jangan mengalokasikan stok di luar transaksi sah.
- Gunakan loading, empty, error, success dan disabled state yang relevan;
  feedback penting dapat dibaca teknologi bantu. Fokus keyboard tetap
  masuk akal setelah validasi, dialog, navigasi dan pemulihan error.

### 15.5 Kriteria penerimaan tambahan Seamless UX

Kriteria UX berikut melengkapi, bukan mengganti, AC-01 sampai AC-11 dalam
`ANALISIS_KEBUTUHAN.md`. Semua berstatus **belum diuji** saat revisi ini.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UX-01 | Pilih tanggal di Beranda > Katalog > Detail | Rentang tetap sama dan stok sesuai tanggal; tidak perlu input ulang. |
| UX-02 | Atur pencarian/filter/sort > Detail > Back | Konteks daftar pulih; reset mengembalikan filter ke default yang jelas. |
| UX-03 | Guest pilih produk, tanggal dan qty > login User | Checkout terbuka dengan intent sebelumnya; stok divalidasi ulang; redirect eksternal/role lain ditolak. |
| UX-04 | Ubah tanggal atau qty di Detail dan Checkout | Durasi inklusif, stok, harga dan total konsisten; perubahan harga/stok dijelaskan sebelum submit. |
| UX-05 | Submit dengan isian salah atau stok berubah | Error spesifik dan input valid dipertahankan; fokus membantu memperbaiki data. |
| UX-06 | Klik submit dua kali, reload atau ulang request | Satu intent tidak menciptakan booking ganda; hasil transaksi dapat ditemukan. |
| UX-07 | Pending unpaid kedaluwarsa atau jaringan gagal | Status sesuai server; pemulihan aman; tidak ada klaim sukses sebelum bukti transaksi. |
| UX-08 | Cek booking dan ajukan pembatalan | Verifikasi kontak aman, status dan langkah berikutnya jelas, alokasi tetap ditahan saat pengajuan pending. |
| UX-09 | Berpindah halaman dan reload setelah mengganti tema | Tema bertahan, informasi dan pilihan tidak hilang; kedua tema tetap terbaca. |
| UX-10 | Jalankan alur utama dengan keyboard dan viewport 360/390/768/1024/1440 px | Tidak overflow tak disengaja; fokus, label, reflow, target sentuh dan reduced motion sesuai spesifikasi. |
| UX-11 | Staff buka booking dari daftar, proses pengembalian penuh, lalu kembali | Filter relevan bertahan; tindakan hanya sesuai izin/status; stok dan perawatan mencerminkan hasil pemeriksaan. |
| UX-12 | Admin buka ringkasan/laporan tanpa data atau saat query gagal | Periode jelas; empty/error state berbeda; tidak ada statistik palsu; pemulihan tersedia. |

### 15.6 Definition of Done tambahan

- Tinjau alur nyata dari Beranda hingga Riwayat Sewa, serta dari daftar
  Booking Staff sampai pengembalian dan pembaruan inventaris.
- Catat skenario, langkah, hasil aktual, bukti screenshot/log, serta status
  PASS/FAIL/belum diuji pada setiap kriteria yang relevan di tiap fase.
- Uji alur pada kedua tema, breakpoint yang ditentukan, keyboard-only,
  kondisi stok berubah, permintaan ganda, error validasi, dan koneksi gagal.
- Lakukan uji kegunaan dengan pengguna representatif sebelum mengklaim
  pengalaman lancar; catat hambatan, kesalahan, dan temuan, bukan skor
  atau hasil rekaan. Tutup temuan kritis sebelum menyatakan siap pakai.
- Hasil UX tidak menggantikan Delivery Gate Anti-Slop maupun pengujian
  fungsional, transaksi, keamanan, dan aksesibilitas.

**Referensi pola interaksi:** Skyscanner (pencarian/filter), Airbnb
(ringkasan reservasi), Decathlon (hierarki informasi produk), dan
Booqable (operasional rental) merupakan inspirasi konseptual, bukan
standar sertifikasi atau layout untuk disalin. Arah visual tetap Outdoor
Editorial / Field Notes, dengan pendekatan Refined Outdoor yang terinspirasi Japanese Outdoor Editorial
untuk Beranda/artikel, Functional Outdoor Rental untuk katalog,
Reservation First untuk detail/checkout dan Operational Field Notes
untuk dashboard. Pemilihan komposisi final tetap melalui tinjauan mockup.


## 16. Revisi desain yang disetujui (v1.3)

- Refined Outdoor: interpretasi yang lebih tenang dan elegan dari Outdoor
  Editorial / Field Notes. Lora untuk headline editorial; DM Sans untuk
  body, navigasi, form, tombol, harga dan dashboard. Hierarki, dials
  ENERGY 2 / RHYTHM 2 / MOTION 1, dan seluruh palet tetap sama.
- Date First (Beranda) dan Compact (Katalog) memakai nilai tanggal yang
  sama setelah pencarian diterapkan. Durasi inklusif tampil saat rentang
  valid; kesalahan dekat form; tombol tidak aktif saat rentang tidak valid.
  Perubahan tanggal yang belum diterapkan tidak boleh diam-diam mengubah
  stok atau hasil pencarian.
- Guest boleh memilih tanggal, mengecek ketersediaan, melihat detail dan
  menentukan kuantitas. Login diwajibkan pada checkout; stok ditahan hanya
  setelah booking sah. Wajib validasi ulang harga, stok dan tanggal di server.
- Untuk rilis produksi, uji font aktual, fallback offline, keyboard,
  loading/error/empty/success/disabled pada kedua tema dan semua breakpoint.
  Revisi ini adalah spesifikasi yang disetujui, bukan bukti kelulusan uji.


## 17. Functional Landing Page + Adaptive Homepage (v1.4)

**Keputusan pengguna:** Functional Landing Page dengan karakter Refined
Outdoor, serta Adaptive Homepage setelah login. Bagian ini melengkapi
Bagian 7, 8.1, 15 dan 16, tanpa mengubah aturan bisnis. Identitas visual,
Lora + DM Sans, token warna light/dark dan dials 2/2/1 tetap berlaku.

**Design Read Beranda:** Reading this as: functional rental landing page
for guests and authenticated renters, in Refined Outdoor / Field Notes
visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.
Fokus: menentukan tanggal dan meneruskan pencarian ke katalog.

### 17.1 Urutan dan tujuan section

| Section | Tujuan |
|---|---|
| Header | Navigasi, tema, autentikasi atau menu akun yang sesuai status. |
| Hero | Headline Lora, narasi ringkas dan satu foto nyata atau placeholder berlabel. |
| Date First | Pilih tanggal, durasi inklusif, cek stok tanpa akun. |
| Kategori | Tautan fungsional menuju filter katalog sesuai kategori. |
| Pilihan perlengkapan | Produk nyata dari database; empty state jika belum tersedia. |
| Paket camping | Jalur langsung ke katalog paket; tidak menampilkan stok fiktif. |
| Cara sewa | Langkah reservasi, pembayaran simulasi, ambil dan kembali. |
| Panduan | Artikel nyata; draf demonstrasi dilabeli dalam prototype. |
| Bantuan | Aturan sewa relevan dan jam operasional yang disetujui. |
| Footer | Navigasi berfungsi dan informasi bisnis yang terverifikasi. |

- Tidak menggunakan hero satu layar penuh; tindakan pencarian harus dekat
  dengan awal halaman. Ketentuan komposisi hero dan penempatan form
  diperbarui pada Bagian 18 sesuai persetujuan pengguna.
- Gunakan separator dan spacing untuk ritme; kartu hanya untuk konten
  yang benar-benar perlu dikelompokkan. Foto placeholder bukan inventaris.
- CTA utama hero dan form tanggal mengikuti Bagian 18. CTA kategori,
  paket dan panduan bersifat lokal, mendukung penelusuran.

### 17.2 Adaptive Homepage

- Guest dan User memakai layout, alamat halaman, navigasi utama dan
  design tokens yang sama. Guest melihat akses Masuk (pendaftaran pada layar login produksi) dan informasi
  cek stok tanpa akun. User melihat Riwayat Sewa/Profil/Keluar,
  judul form Rencana perjalananmu, dan akses riwayat relevan.
- Jangan memaksa login untuk mencari tanggal, melihat stok atau produk.
  Login biasa menuju Beranda; login dari checkout kembali ke checkout
  dengan intent yang tervalidasi. Staff/Admin ke dashboard sesuai role.
- Jangan menampilkan data pribadi sebelum autentikasi. Logout harus
  membersihkan konteks privat; konteks pencarian publik boleh bertahan.
- Katalog tetap Compact dan memakai rentang tanggal yang diterapkan.
  Aksi kategori menerapkan filter yang sesuai tanpa menghapus tanggal.

### 17.3 Acceptance checks tambahan

| ID | Target |
|---|---|
| UX-13 | Guest dapat menggunakan Date First tanpa login; tanggal dan durasi terbawa ke Compact. |
| UX-14 | Login biasa menuju Beranda adaptif; tema, tanggal dan layout tetap konsisten; akun terlihat hanya setelah login. |
| UX-15 | Login dari checkout kembali ke checkout, bukan Beranda; produk, kuantitas dan tanggal tervalidasi kembali. |
| UX-16 | Kategori, paket, panduan dan aturan sewa memiliki tujuan yang sesuai; tidak ada tautan mati. |
| UX-17 | Pada 360/390/768/1024/1440 px, kedua tema dan keyboard, form ditemukan dengan mudah; hero tidak menghalangi tugas. |

Kriteria di atas belum merupakan bukti kelulusan aplikasi PHP. Prototype
hanya menguji simulasi interaksi; keamanan, data nyata, persistensi server,
aksesibilitas menyeluruh dan Delivery Gate tetap memerlukan pengujian.


## 18. Functional Immersive Landing Page dan Structured Footer (v1.5)

**Keputusan pengguna:** hero immersive full-width mengacu pada komposisi
referensi pengguna, tanpa menyalin brand TrailBlaze. Refined Outdoor, Lora +
DM Sans, Forest Green & Cream, dials 2/2/1, Adaptive Homepage, Anti-Slop
DURING dan Seamless UX tetap berlaku. Bagian ini menggantikan ketentuan
hero split-layout dan CTA hero sebelumnya.

**Design Read:** Reading this as: functional immersive rental landing page
for guests and authenticated renters, in Refined Outdoor / Field Notes
visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1. Fokus: mulai pencarian
sewa tanpa autentikasi yang tidak diperlukan.

- Hero desktop sekitar 560–640 px, mobile lebih ringkas, foto outdoor
  berlisensi atau placeholder jelas. Teks di tengah: Sewa Alat Camping,
  Siap Nanjak. Gunakan overlay gelap secukupnya untuk kontras; tidak
  menambahkan klaim layanan, rating, atau foto inventaris palsu.
- Navbar transparan di atas hero, solid saat scroll, dengan navigasi yang
  berfungsi. Guest: Masuk sebagai CTA sekunder outline di kanan atas,
  pendaftaran melalui halaman login. User: menu akun dengan Riwayat Sewa,
  Profil, Keluar. Role internal tetap diarahkan sesuai hak akses.
- Satu CTA utama hero: Rencanakan Sewamu. Aksi membawa pengguna ke form
  Date First dan fokus ke tanggal mulai tanpa login. Hormati reduced
  motion. Form memakai Cek Ketersediaan, validasi tanggal dan durasi
  inklusif; Compact pada katalog mempertahankan pencarian.
- Tiga informasi ringkas setelah hero: cek ketersediaan, alat dan paket,
  jam operasional 08.00–17.00 WIB. Tidak ada kartu keunggulan fiktif.
- Footer Forest Green, empat kolom desktop: identitas, Jelajahi, Bantuan
  Penyewaan, Operasional. Tablet dua kolom, mobile satu atau dua kolom.
  Gunakan separator dan spacing untuk struktur. Kontak/alamat belum
  tersedia: placeholder berlabel hanya pada pengembangan, bukan produksi.
  Jangan aktifkan tautan yang belum memiliki tujuan. Preview Staff/Admin
  hanya ada di kontrol demonstrasi terpisah, bukan footer produksi.

**Purpose-Gate:** hero memberi konteks camping dan fokus awal; CTA solid
memberi jalur tugas yang jelas, Masuk outline memisahkan kebutuhan akun;
Lora memperkuat karakter editorial dan DM Sans menjaga keterbacaan;
spacing dan separator mengelompokkan informasi; footer memudahkan orientasi
dan bantuan; motion singkat hanya untuk berpindah ke form.

| ID | Target pengujian tambahan |
|---|---|
| UX-18 | Guest menggunakan CTA hero dengan mouse/keyboard; fokus pindah ke tanggal mulai, tanpa login. |
| UX-19 | Header berubah dari Masuk ke menu akun setelah login; login checkout tetap kembali ke checkout. |
| UX-20 | Footer memiliki tujuan nyata, tanpa tautan internal Staff/Admin; reflow pada seluruh breakpoint. |
| UX-21 | Hero dan form dapat dibaca di kedua tema; kontras pada foto aktual, focus-visible, reduced motion dan zoom 200% diuji. |

Status: spesifikasi disetujui, prototype untuk tinjauan. Foto final, logo,
kontak, implementasi PHP/Tailwind dan seluruh Delivery Gate belum final.
