# Addendum Desain Auth — Nggunung.id V2 v1.6

**Keputusan pengguna:** Editorial Split Layout untuk Login dan Register; implementasi mengikuti DESIGN.md v1.5, Refined Outdoor, Forest Green & Cream, Lora + DM Sans, Anti-Slop DURING (session override) dan Seamless UX.

## Design Read

Reading this as: sign-in and renter registration pages for guests and returning users, in Refined Outdoor / Field Notes visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

## Keputusan dan alasan (Purpose-Gate)

- **Desktop split:** sisi kiri ilustrasi editorial berlabel placeholder sebagai identitas dan konteks, sisi kanan formulir yang terfokus agar mudah dipindai.
- **Form login maksimal 440 px, register 520 px:** bidang input proporsional, tidak memenuhi seluruh lebar desktop.
- **Mobile satu kolom:** panel visual kiri tidak ditampilkan pada lebar <=700 px; seluruh field langsung tersedia tanpa scrolling dekoratif.
- **Judul Lora, input DM Sans:** ciri editorial pada judul, keterbacaan pada input dan pesan validasi.
- **Tombol full-width:** satu aksi utama yang jelas; link alternatif Login/Daftar setelah formulir.
- **Auth footer ringkas:** tidak membuat halaman autentikasi terlalu panjang, tanpa mengubah footer publik.
- **Show/hide password:** kontrol keyboard-accessible berlabel, tanpa mengubah pengolahan password.
- **State:** error register dekat field, login error generik, success flash, submit disabled sementara, autofill style, focus-visible. Menunggu validasi browser.

## Guardrail

Tidak mengubah controller, model, CSRF, session, role guard, skema database, koneksi PDO, password hash, atau redirect logic. Aset asli belum tersedia; gunakan ilustrasi `hero-placeholder.svg` dengan label eksplisit. Tidak menambahkan tautan "Lupa kata sandi" karena rute tersebut belum dibangun.

## Checklist penerimaan

- Login/Register menampilkan form ringkas pada desktop, tanpa horizontal overflow 360/390/768/1024/1440.
- Kontras, focus, autofill, light/dark dan 200% zoom harus diuji pada browser lokal.
- Keyboard Tab dan Enter mengoperasikan seluruh field/toggle, berkas error terlihat; tombol tampil/sandi tidak men-submit formulir.
- CSRF, password, session dan redirect tetap lolos uji setelah patch.
- Empty/loading/error/success: autentikasi tanpa data menampilkan form awal, loading submit terlihat, error dirender dari server, flash register muncul setelah sukses; disabled submit pada proses pending.
- Browser manual dan Delivery Gate Anti-Slop belum dapat dinyatakan PASS hanya dari pemeriksaan file.
