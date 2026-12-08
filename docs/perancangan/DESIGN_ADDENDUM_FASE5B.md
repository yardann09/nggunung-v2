# DESIGN ADDENDUM — FASE 5B

- Desain: Refined Outdoor; Light/Dark tetap mengikuti `DESIGN.md`.
- Audiens: penyewa User dan Staff/Admin untuk keputusan operasional.
- Dials: ENERGY=2, RHYTHM=2, MOTION=1.
- Fitur: pembatalan hanya untuk booking confirmed/paid belum diambil; tidak otomatis disetujui.
- Status UI: pending (menunggu keputusan), approved (disetujui), rejected (ditolak) selalu teks + penanda border; bukan warna saja.
- Aksi Staff berbeda dan tidak digabung: `Setujui dan lepaskan stok` vs `Tolak permohonan`.
- Pengisian refund simulasi bebas antara Rp0 dan nilai booking, dengan catatan keputusan; kebijakan otomatis belum ditetapkan.
- State wajib: empty state antrean dan riwayat, error alert, feedback sukses, disabled setelah submit, loading teks, role denial.
- Akses: User tidak melihat antrean Staff; Staff/Admin tidak dapat membuat permohonan atas akun User secara tersembunyi; kebijakan akses dieksekusi di server.
- Breakpoint untuk verifikasi: 360/390/768/1024/1440 piksel; kedua tema; Tab/Shift+Tab dan fokus terlihat; screen reader status feedback.
- Batasan: transaksi MariaDB XAMPP dan uji visual lokal harus diverifikasi setelah instalasi. Jangan menandai PASS sebelum bukti ada.
