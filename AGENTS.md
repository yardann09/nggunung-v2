# Nggunung.id V2 - Agent Instructions

Dokumen sumber utama proyek:

- `docs/perancangan/ANALISIS_KEBUTUHAN.md`: ruang lingkup, role, aturan bisnis, keamanan,
  dan kriteria penerimaan.
- `docs/perancangan/DESIGN.md`: identitas visual, design tokens, spesifikasi halaman,
  light/dark theme, dan standar UI.

## Guardrails proyek

- Nggunung.id V2 adalah rebuild terpisah. Jangan menimpa source code
  atau database V1.
- Stack: PHP Native 8.x, MVC sederhana, PDO MySQL/MariaDB, Tailwind CSS,
  dan XAMPP Windows.
- UI menggunakan Bahasa Indonesia dan Rupiah.
- Pertahankan aturan reservasi, validasi stok berbasis rentang tanggal,
  transaksi anti-overselling, autentikasi, role guard, CSRF, dan
  simulasi pembayaran sesuai `docs/perancangan/ANALISIS_KEBUTUHAN.md`.
- Implementasikan light/dark toggle yang benar-benar berfungsi sesuai
  `docs/perancangan/DESIGN.md`; jangan hanya menggambar kontrol tema.
- Jangan membuat data inventaris, foto, harga, rating, testimoni,
  statistik, kontak, atau klaim bisnis fiktif.
- Jangan mengklaim pengujian PASS sebelum pengujian benar-benar
  dijalankan dan hasilnya tersedia.
- Sebelum mengubah aturan bisnis atau keputusan desain yang sudah
  disetujui, jelaskan dampaknya dan minta persetujuan.

<!-- antislop:start -->

## antislop

For UI, copy, people, mobile layout, or code comments work, read
`docs/ai/antislop.md` (core) and then the skill for the task:

- UI / visual: `skills/antislop-ui/SKILL.md`
- Copy & text: `skills/antislop-copywriting/SKILL.md`
- People: `skills/antislop-human/SKILL.md`
- Mobile / responsive: `skills/antislop-layoutmobile/SKILL.md`
- Code comments: `skills/antislop-code/SKILL.md`

Before starting, follow the core's "Two Usage Modes" section in strict
order: explicit session instruction first, then global preference, then
ask. A session instruction always wins. For a resolved mode, say
`antislop active: <mode> (session override).` or
`antislop active: <mode> (global preference).` once before presenting
findings or making edits, using the actual mode and source.
Acknowledging the user's request without naming the source does not
replace this notice.

Only an explicit choice of antislop during or after selects a session
mode. A request to review, audit, or avoid file edits does not select a
mode; read the global preference in that case. Another skill's mode does
not select antislop's mode. If the mode is unresolved, ask during/after
and end the response; wait for the answer before any UI review,
planning, or concept.

To update antislop later: download `antislop.md` again, or run
`npx antislop-ai --update` if it was installed as skill folders.

<!-- antislop:end -->
