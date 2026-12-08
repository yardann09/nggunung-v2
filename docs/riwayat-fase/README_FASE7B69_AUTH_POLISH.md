# Fase 7B-6.9 — Auth Layout & Navigation Final Polish

## Instalasi
1. Backup lengkap folder `C:\xampp\htdocs\NGGUNUNG_V2_FASE7B_PREVIEW` dan jangan menimpa V1.
2. Patch **incremental** ini memerlukan Fase 7B-6.8 sudah terpasang. Ekstrak ZIP di folder sementara.
3. Salin `resources/views/auth/login.php`, `resources/views/auth/register.php`, `resources/views/layouts/public.php`, dan `public/assets/css/phase7b69-auth-polish.css` ke jalur identik dalam folder preview. Jangan menimpa folder proyek secara keseluruhan.
4. Reload Firefox dengan `Ctrl+0` lalu `Ctrl+Shift+R`.

## Perubahan
- Login/register: tautan alternatif menjadi tombol secondary outline yang tetap merupakan `<a>`.
- Header Guest di halaman auth: tautan Masuk menjadi outline di desktop; **disembunyikan hanya pada auth mobile**, sebab form sudah menyediakan jalan ke halaman Login.
- Footer login menempel bagian bawah viewport jika konten pendek melalui flex `min-height:100dvh`, tanpa CSS global.
- Register mendapatkan ruang vertikal desktop; halaman tetap bisa scroll pada layar pendek.
- CSS semua scoped pada `body.is-auth`; tidak mengubah backend, CSRF, `next`, route, PDO, atau role.

## QA yang harus dikerjakan pada Firefox XAMPP
1. 360, 390, 768, 1024, 1440 px — login/register tanpa horizontal overflow; tombol footer tidak menutupi field.
2. Pada mobile Guest: header hanya logo, tema, dan Menu; di desktop terlihat tombol Masuk outline.
3. Tombol alternatif berpindah halaman dengan benar; Tab, Shift+Tab, Enter, Escape (drawer), focus-visible.
4. Kedua tema; invalid/empty/success form; password toggle; login User, Staff, Admin; `next` checkout; CSRF invalid 419.
5. Pastikan navbar publik dan sidebar Staff/Admin tidak berubah.

## Status
Pemeriksaan sintaks dan struktur bisa dilakukan saat pembuatan patch. Pengujian interaksi PHP/MySQL di XAMPP pengguna tetap PENDING sampai dilakukan secara lokal.
