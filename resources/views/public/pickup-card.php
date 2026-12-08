<?php
use App\Services\BookingDisplay;
?>
<div class="wrap page-content f7u p4c-page p4c-narrow p4c-pickup-page">
  <nav class="p4c-inline-nav p4c-no-print" aria-label="Navigasi kartu">
    <?php if (is_array($user ?? null) && ($user['role'] ?? '') === 'user'): ?><a class="outline" href="<?= e(url('riwayat-sewa')) ?>">Riwayat sewa</a><?php endif; ?>
    <a class="outline" href="<?= e(url('cek-booking')) ?>">Cek booking</a>
    <button type="button" class="outline p4c-js-button" data-print-booking hidden>Cetak kartu</button>
  </nav>
  <article class="p4c-pickup-card f7u-card" aria-labelledby="pickup-title">
    <div class="p4c-card-header"><p class="eyebrow">NGGUNUNG.ID / DEMONSTRASI</p>
      <h1 id="pickup-title">Kartu pengambilan alat</h1>
      <p class="p4c-demo-warning">Kartu demonstrasi, bukan bukti serah-terima atau identitas resmi.</p></div>
    <div class="p4c-code-line"><span class="muted">Kode booking</span>
      <strong class="p4c-code" tabindex="-1"><?= e($booking['booking_code']) ?></strong>
      <button type="button" class="outline p4c-js-button p4c-no-print" data-copy-booking="<?= e($booking['booking_code']) ?>" hidden>Salin kode</button>
      <span class="p4c-copy-status small p4c-no-print" aria-live="polite"></span>
    </div>
    <dl class="p4c-facts">
      <div><dt>Status</dt><dd>Terkonfirmasi · Pembayaran simulasi</dd></div>
      <div><dt>Perlengkapan</dt><dd><?= e($booking['product_name']) ?></dd></div>
      <div><dt>Jumlah</dt><dd><?= e((string)$booking['quantity']) ?> unit</dd></div>
      <div><dt>Periode</dt><dd><?= e($booking['start_date']) ?> hingga <?= e($booking['end_date']) ?></dd></div>
      <div><dt>Batas pengembalian</dt><dd><?= e(BookingDisplay::timeWib($booking['return_due_at'])) ?></dd></div>
      <div><dt>Jam operasional</dt><dd>08.00–17.00 WIB</dd></div>
    </dl>
    <section class="p4c-checklist" aria-labelledby="checklist-title">
      <h2 id="checklist-title">Daftar pemeriksaan saat pengambilan</h2>
      <p class="muted small">Diisi bersama Staff saat serah terima; kolom berikut belum menunjukkan pemeriksaan yang sudah dilakukan.</p>
      <ul>
        <li><span class="p4c-check-square" aria-hidden="true"></span> Cocokkan kode booking dengan catatan Staff</li>
        <li><span class="p4c-check-square" aria-hidden="true"></span> Periksa jumlah dan kondisi alat</li>
        <li><span class="p4c-check-square" aria-hidden="true"></span> Jelaskan aturan pengembalian</li>
      </ul>
    </section>
    <p class="p4c-card-footer">Pengembalian sebelum pukul 17.00 pada tanggal terakhir. Hingga 18.00 hanya dengan janji khusus Staff. Pemeriksaan aktual tercatat pada modul operasional.</p>
  </article>
</div>
