# Addendum DESIGN.md — Dashboard dengan Fokus Role Berbeda

*Disetujui pengguna untuk Nggunung.id V2; tidak mengganti brand, `DESIGN.md`, atau sistem light/dark.*

## Staff / Operational Workspace
- Tujuan utama: menemukan dan memahami pekerjaan harian lebih dulu.
- Hierarki: judul operasional → ringkasan hari ini → booking/pembatalan terbaru → bantuan status fitur.
- Navigasi dalam halaman: ringkasan, booking, pembatalan; pintasan inventaris/kategori berfungsi.
- Belum mengaktifkan tombol terima/tolak/pengembalian sebelum backend bisnis tersedia.

## Admin / Management Overview
- Tujuan utama: membaca kesehatan operasional dan mengambil arah pengelolaan.
- Hierarki: ikhtisar 30 hari → tren 7 hari → pemakaian stok → transaksi terkini.
- Bisa menuju Area Staff; fitur manajemen akun/audit aktivitas Staff dicatat sebagai backlog, bukan link palsu.

## Visual dan UX
- Forest Green `#163C31`, Cream `#F6F4EA`, Moss dan Trail sesuai token; dark mode pakai variabel yang ada.
- Lora pada headline, DM Sans pada KPI, grafik, tabel, dan navigasi.
- Panel navigasi kontekstual kiri di desktop; berubah menjadi bar pintasan yang membungkus pada tablet/mobile. Header/dropdown akun tetap sama.
- Setiap empty state menjelaskan mengapa tidak ada data. Error state tidak membuka detail database. Data wajib berasal dari query MySQL.
- ENERGY 2 / RHYTHM 2 / MOTION 1; animasi tidak dekoratif, scroll anchor tidak memaksa smooth motion.
- Minimum aksesibilitas: link yang bisa di-Tab, fokus nyata, heading/label dan tabel semantik, tombol minimal 44 px, uji kelima breakpoint serta kedua tema.

## Pengujian
- Syntax, kontrak markup, keamanan escape/output dan integrasi perlu diuji pada source yang benar-benar dipasang.
- Di luar pengujian yang telah dilakukan, browser lokal, tema, keyboard, responsive, dan query real-time tidak boleh dinyatakan PASS tanpa bukti.
