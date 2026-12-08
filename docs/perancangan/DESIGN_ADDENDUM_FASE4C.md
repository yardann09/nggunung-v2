# Design Addendum: Fase 4C

Tidak mengganti `DESIGN.md` utama. Mengikuti Forest Green & Cream, Lora + DM Sans, Refined Outdoor, ENERGY 2 / RHYTHM 2 / MOTION 1.

| Keputusan | Tujuan |
|---|---|
| Riwayat disusun sebagai baris informasi dengan pemisah halus | Mempercepat pencarian kode, tanggal, dan status dibanding kartu dekoratif |
| Kode booking diberi wrapping dan aksi salin | Mengurangi salah pengetikan tanpa overflow mobile |
| Status teks dan penanda garis | Tetap dapat dibaca tanpa bergantung warna |
| Verifikasi menggunakan dua field dan POST | Mencegah kontak masuk URL / browser history |
| Kartu cetak berlabel demonstrasi, tidak membuat QR palsu | Tidak menyamar sebagai bukti pengambilan nyata |
| Tombol cetak/salin muncul sesudah JS tersedia | Tidak menyisakan tombol yang tidak berfungsi |
| Tidak ada foto/estimasi/testimoni baru | Menghormati data bisnis dan inventaris asli |

States: loading submit, empty riwayat, invalid contact + throttled, success status, kartu tidak tersedia untuk pending/cancelled, tema light/dark. Responsif untuk 360, 390, 768, 1024, dan 1440 px harus diuji ulang melalui browser XAMPP pengguna. Keyboard native form/tab serta fokus terlihat; interaksi menu tetap mengikuti navbar lama.
