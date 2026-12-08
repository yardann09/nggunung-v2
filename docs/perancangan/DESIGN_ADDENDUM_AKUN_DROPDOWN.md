# Addendum DESIGN.md — Navbar akun Staff/Admin

**Keputusan disetujui:** Opsi B, **Theme Toggle + Account Dropdown**.

- **Jenis layar:** navigasi ruang kerja Staff dan Admin untuk pengelolaan inventaris saat ini; kelak transaksi dan laporan.
- **Audiens:** pengguna internal dengan pekerjaan berulang; informasi role dan jalan keluar akun harus jelas.
- **Visual language:** Refined Outdoor / Outdoor Editorial / Field Notes; Forest Green & Cream, Lora dan DM Sans; **ENERGY 2 / RHYTHM 2 / MOTION 1**.
- **Keputusan desain:** ikon tema 44×44; nama pengguna, role dan Logout dikelompokkan dalam disclosure account; navbar tidak lagi menampilkan tiga elemen identitas secara terpisah.
- **Hak akses:** menu hanya presentasi; otorisasi server-side tetap dilakukan oleh role guard. Admin tetap dapat mengakses fungsi Staff.
- **Interaksi:** `<details>` + `<summary>` native (Enter/Space), Escape menutup dan mengembalikan fokus, klik luar menutup; Tab menavigasi tautan dan tombol; seluruh aksi logout tetap POST + CSRF; pilihan light/dark disimpan seperti sebelumnya.
- **Mobile:** label nama disembunyikan di layar sempit, avatar role tetap ada dengan nama aksesibel; navigasi utama mengikuti tombol Menu yang sudah ada.
- **State:** terbuka/tertutup, hover, focus-visible, logout POST; apabila JavaScript ekstensi gagal, disclosure masih berfungsi secara native. Tidak ada loading palsu.
- **Tombol yang belum punya endpoint** tidak ditambahkan. Manajemen akun, grafik dan audit Staff masih pekerjaan fase berikutnya.
- **Status uji:** source patch dapat diuji statis dan melalui CLI; hasil browser XAMPP pengguna, kedua tema, keyboard dan breakpoint harus diverifikasi setelah instalasi.
