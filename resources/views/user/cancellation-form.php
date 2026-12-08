<?php
$last=$booking['cancellation'];
$eligible=$booking['status']==='confirmed'&&$booking['payment_status']==='paid';
$statusLabels=['pending'=>'Menunggu keputusan','approved'=>'Disetujui','rejected'=>'Ditolak'];
?>
<div class="wrap page-content f7u f7u-cancellation phase5b">
  <header class="f7u-page-heading"><p class="f7u-kicker">AREA PENYEWA / PEMBATALAN</p><h1>Ajukan pembatalan.</h1><p class="muted">Pengajuan diperiksa Staff/Admin. Mengirim permohonan tidak langsung membatalkan booking atau melepas stok.</p></header>
  <?php $activeUserPage='cancel';require APP_ROOT.'/resources/views/components/user-nav.php'; ?>
  <?php if($notice): ?><div class="f7u-notice f7u-notice--success" role="status"><?= e($notice) ?></div><?php endif; ?>
  <?php if($validationError): ?><div class="f7u-notice f7u-notice--error" role="alert" id="f7u-cancel-error"><?= e($validationError) ?></div><?php endif; ?>
  <div class="f7u-main-grid">
    <section class="f7u-card" aria-labelledby="f7u-cancel-booking-title"><p class="f7u-kicker">BOOKING TERPILIH</p><h2 id="f7u-cancel-booking-title"><?= e($booking['product_name']) ?></h2>
      <dl class="f7u-facts">
        <div><dt>Kode booking</dt><dd><?= e($booking['booking_code']) ?></dd></div>
        <div><dt>Jumlah</dt><dd><?= e((string)$booking['quantity']) ?> unit/paket</dd></div>
        <div><dt>Periode</dt><dd><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?></dd></div>
        <div><dt>Status</dt><dd><?= e(\App\Services\BookingDisplay::combined((string)$booking['status'],(string)$booking['payment_status'])) ?></dd></div>
        <div><dt>Biaya simulasi</dt><dd><?= e(rupiah($booking['total_price'])) ?></dd></div>
      </dl>
      <?php if($last): ?>
      <div class="f7u-inline-note"><strong>Permohonan terakhir: <?= e($statusLabels[$last['status']]??$last['status']) ?></strong><p><?= e($last['reason']) ?></p>
        <?php if($last['review_note']):?><p>Catatan petugas: <?= e($last['review_note']) ?></p><?php endif; ?>
        <a href="<?= e(url('pembatalan-saya')) ?>">Lihat semua permohonan</a></div>
      <?php endif; ?>
      <a class="outline" href="<?= e(url('riwayat-sewa')) ?>">← Kembali ke riwayat</a>
    </section>
    <aside class="f7u-card" aria-labelledby="f7u-cancel-action-title">
      <p class="f7u-kicker">LANGKAH BERIKUTNYA</p>
      <?php if($eligible): ?>
        <h2 id="f7u-cancel-action-title">Mengapa ingin membatalkan?</h2><p class="muted">Isi alasan 10–1000 karakter. Status booking menjadi menunggu pembatalan sampai keputusan Staff/Admin.</p>
        <form method="post" action="<?= e(url('pembatalan-kirim')) ?>" class="f7u-form" data-p5b-submit>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
          <div class="f7u-field"><label for="p5b-reason">Alasan pembatalan <span aria-hidden="true">*</span></label><textarea id="p5b-reason" name="reason" minlength="10" maxlength="1000" rows="5" required aria-describedby="p5b-reason-help"><?= e(is_string($_POST['reason']??null)?$_POST['reason']:'') ?></textarea><p id="p5b-reason-help" class="f7u-helper">Permohonan belum membatalkan booking dan belum menghasilkan refund otomatis.</p></div>
          <label class="f7u-check"><input type="checkbox" required name="ack" value="yes"><span>Saya memahami bahwa permohonan membutuhkan keputusan Staff/Admin sebelum pembatalan berlaku.</span></label>
          <button class="primary f7u-full-button" type="submit">Kirim permohonan</button>
        </form>
      <?php elseif($booking['status']==='cancellation_pending'): ?>
        <h2 id="f7u-cancel-action-title">Sedang diperiksa.</h2><p role="status">Permohonan sebelumnya masih menunggu keputusan. Permohonan ganda tidak dapat dikirim.</p>
      <?php else: ?>
        <h2 id="f7u-cancel-action-title">Belum dapat diajukan.</h2><p role="status">Pembatalan baru hanya untuk booking terkonfirmasi, lunas simulasi, dan belum diambil. Periksa status terkini pada riwayat.</p>
      <?php endif; ?>
    </aside>
  </div>
</div>
