# Design Addendum — Fase 5A Operasional

**Design Read**: Reading this as a **transactional operations workspace** for **Staff/Admin**, in **Refined Outdoor / Outdoor Editorial–Field Notes** visual language, ENERGY 2 / RHYTHM 2 / MOTION 1.

**Fokus:** status booking dan tindakan yang sah di waktu yang sah, bukan dashboard angka baru.

- **Jalur prioritas:** Antrean → Detail booking → (ambil alat / buat janji khusus / terima seluruh unit) → Konfirmasi status dan audit.
- **Tata letak:** antrean memakai tabel dengan overflow internal pada mobile; detail menampilkan grid metadata, lalu satu tindakan relevan per status; jadwal khusus sekunder; audit bawah.
- **Token:** dari `DESIGN.md` (`--bg`, `--surface`, `--soft`, `--text`, `--muted`, `--accent`, `--border`, `--primary`). Tidak mengubah brand Forest Green & Cream, font Lora + DM Sans, dan toggle tema yang sudah ada.
- **Pola UX:** Server menjelaskan kenapa tombol disable sebelum tanggal; tindakan tulis melalui POST+CSRF, error jelas, success setelah redirect, empty state dengan reset filter; transaksi ganda idempoten.
- **Keamanan:** peran di server, bukan semata navbar; tidak menampilkan kontak pribadi secara tidak perlu.
- **Status UI:** loading saat navigasi biasa belum punya skeleton khusus (browser memakai indikator navigasi), empty pada daftar, error melalui alert dan 422/503, success flash, disabled pada tindakan di luar waktu.
- **Keyboard:** label input, fieldset/legend untuk kondisi, checkbox konfirmasi, native button dan fokus terlihat dari stylesheet global; perlu uji keyboard pada browser pengguna.
- **Breakpoint target:** 360/390/768/1024/1440; reflow internal CSS disiapkan, belum terverifikasi pada browser otomatis.
- **Aturan bisnis:** 08.00–17.00; pengembalian 17.01–18.00 janji khusus; toleransi 1 jam; pengembalian parsial ditolak; biaya denda P2. Catat rusak ke perawatan, bukan mengurangi stok total secara langsung.
- **Konflik potensial:** jika seseorang ingin mengizinkan pengambilan sebelum tanggal mulai, itu perubahan kebijakan dan harus disetujui terpisah; patch ini sengaja memblokir.
