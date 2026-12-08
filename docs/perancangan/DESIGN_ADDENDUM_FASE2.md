# Addendum untuk DESIGN.md v1.5 — Fase 2

Design Read: Login & Register untuk Guest, Profil untuk User, Area Staff/Admin untuk masing-masing role, Refined Outdoor / Field Notes, ENERGY 2 / RHYTHM 2 / MOTION 1.

- Bahasa visual tetap Forest Green & Cream, light/dark toggle dan Lora + DM Sans.
- Label form terlihat, `autocomplete` yang benar, fokus keyboard, pesan error per field, sukses register, dan generic error login tanpa membocorkan status akun.
- Hanya User yang dapat dibuat melalui register; Staff/Admin memerlukan proses provisioning atau pengelolaan oleh Admin pada fase berikutnya.
- Guest tetap dapat memilih tanggal dan memeriksa katalog. Hanya proses privat yang meminta login.
- Login normal User menuju Beranda adaptif; Staff/Admin menuju area khusus role; redirect yang menuju URL eksternal tidak diizinkan.
- Footer dan hero Refined Outdoor yang sudah disetujui tidak diubah.
- Browser light/dark, loading/error/empty/success, navigation keyboard, 360/390/768/1024/1440 dan zoom 200% masih harus diuji secara nyata sebelum menyatakan PASS.
- Lima skill tambahan Anti-Slop belum tersedia; hanya aturan Core yang dipakai.
