<?php
use App\Services\BookingDisplay;
$status=(string)$booking['status'];$confirmed=BookingDisplay::pickupAllowed($booking);$late=BookingDisplay::expiredPending($booking);
?>
<div class="wrap page-content f7u f7u-public-status p4c-page p4c-narrow">
  <nav class="f7u-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('cek-booking')) ?>">Cek booking</a><span aria-hidden="true">/</span><span aria-current="page">Hasil verifikasi</span></nav>
  <header class="f7u-page-heading"><p class="f7u-kicker">VERIFIKASI BERHASIL</p><h1>Status reservasi.</h1><p class="muted">Data terbatas hanya tersedia selama sesi verifikasi 10 menit. Kontak penyewa tidak ditampilkan.</p></header>
  <section class="f7u-card" aria-labelledby="status-summary-title">
    <div class="f7u-inline-head"><h2 id="status-summary-title">Rincian booking</h2><span class="p4c-state p4c-state--<?= e($status) ?>"><?= e(BookingDisplay::status($status)) ?></span></div>
    <p class="f7u-kicker f7u-kicker--spaced">KODE BOOKING</p>
    <div class="f7u-codebar"><strong class="p4c-code" tabindex="-1"><?= e($booking['booking_code']) ?></strong><button type="button" class="outline p4c-js-button" data-copy-booking="<?= e($booking['booking_code']) ?>" hidden>Salin kode</button><span class="p4c-copy-status f7u-helper" aria-live="polite"></span></div>
    <dl class="f7u-facts">
      <div><dt>Perlengkapan</dt><dd><?= e($booking['product_name']) ?> · <?= e((string)$booking['quantity']) ?> unit/paket</dd></div>
      <div><dt>Periode</dt><dd><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?> (<?= e((string)$booking['duration_days']) ?> hari)</dd></div>
      <div><dt>Biaya simulasi</dt><dd><?= e(rupiah($booking['total_price'])) ?></dd></div>
      <div><dt>Pembayaran</dt><dd><?= e(BookingDisplay::payment((string)$booking['payment_status'])) ?> (simulasi)</dd></div>
      <div><dt>Pengembalian</dt><dd><?= e(BookingDisplay::timeWib($booking['return_due_at'])) ?></dd></div>
    </dl>
    <?php if(in_array($status,['pending','confirmed','ongoing','completed'],true)):
      $steps=['pending'=>'Menunggu pembayaran','confirmed'=>'Terkonfirmasi','ongoing'=>'Sedang disewa','completed'=>'Selesai'];$current=array_search($status,array_keys($steps),true); ?>
      <section class="f7u-progress" aria-label="Tahap booking"><h3>Perjalanan status</h3><ol>
        <?php foreach($steps as $key=>$label):$i=array_search($key,array_keys($steps),true);?><li class="<?= $i===$current?'is-current':($i<$current?'is-done':'') ?>" <?= $i===$current?'aria-current="step"':'' ?>><?= e($label) ?></li><?php endforeach; ?>
      </ol></section>
    <?php else: ?><div class="f7u-inline-note"><strong>Status saat ini</strong><p><?= e(BookingDisplay::status($status)) ?></p></div><?php endif; ?>
    <?php if($late): ?><div class="f7u-notice" role="status">Tenggat simulasi telah lewat. Status akhir akan diperbarui melalui proses kedaluwarsa; booking belum bisa diambil.</div><?php endif; ?>
    <div class="f7u-actions">
      <?php if($confirmed):?><a class="primary" href="<?= e(url('kartu-pengambilan',['id'=>$booking['id']])) ?>">Lihat kartu pengambilan demonstrasi</a>
      <?php else: ?><p class="f7u-helper" role="status">Kartu pengambilan tersedia setelah booking terkonfirmasi dan lunas (simulasi).</p><?php endif; ?>
      <a class="outline" href="<?= e(url('cek-booking')) ?>">Periksa booking lain</a>
    </div>
  </section>
  <?php require APP_ROOT . '/resources/views/_partials/booking-incident.php'; ?>
</div>
