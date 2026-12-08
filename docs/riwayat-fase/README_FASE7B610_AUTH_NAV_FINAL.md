# Nggunung.id V2 — Fase 7B-6.10 Auth Navigation Final

## Keputusan UI
- Register: hapus tombol duplikatif **Kembali ke Masuk** di bagian atas.
- Register: pertahankan **Buat akun** sebagai primary action dan **Masuk ke akun** sebagai satu-satunya aksi navigasi alternatif di bawah formulir.
- Login: tetap memakai **Kembali ke Beranda** agar pengunjung dapat keluar dari alur autentikasi, serta **Daftar sebagai penyewa** sebagai aksi alternatif.
- Navbar desktop/mobile, warna, tipografi, gambar, dan seluruh alur autentikasi tidak berubah pada patch ini.

## Instalasi
1. Backup file `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW\resources\views\auth\register.php`.
2. **Pastikan patch Fase 7B-6.9 sudah terpasang.**
3. Salin `resources/views/auth/register.php` dari ZIP ke path yang sama di folder PREVIEW (bukan V1 atau http-test).
4. Reload Firefox `Ctrl+Shift+R`.

## QA yang harus dijalankan di XAMPP
- Mobile 360/390 px dan desktop 1024/1440 px: heading Register tidak terpotong; tidak ada overflow horizontal.
- Register: tombol **Kembali ke Masuk** tidak tampil; **Masuk ke akun** tepat di bawah **Buat akun** dan mengarah ke halaman Login.
- Keyboard: Tab dapat menjangkau field dan kedua aksi; fokus terlihat.
- Tema terang/gelap; validasi form, CSRF 419, password toggle dan pendaftaran akun User berjalan seperti semula.
- Login: tautan Kembali ke Beranda dan Daftar sebagai penyewa tetap berfungsi.

## Batas verifikasi
PHP lint teruji dalam pembuatan patch. Pengujian Firefox lokal dan database belum dilakukan.
