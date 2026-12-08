<?php
use App\Services\BookingDisplay;
$status = (string)$booking['status'];
$payment = (string)$booking['payment_status'];
$isPending = $status === 'pending' && $payment === 'unpaid';
$isConfirmed = $status === 'confirmed' && $payment === 'paid';
$isCancelled = $status === 'cancelled';
$pickup = BookingDisplay::pickupAllowed($booking);
$expires = BookingDisplay::timeWib($booking['payment_expires_at'] ?? null);
$due = BookingDisplay::timeWib($booking['return_due_at'] ?? null);
?>
<div class="wrap page-content f7u f7u-receipt phase4b-page checkout-page">
  <nav class="f7u-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('riwayat-sewa')) ?>">Riwayat sewa</a><span aria-hidden="true">/</span><span aria-current="page">Detail booking</span></nav>
  <header class="f7u-page-heading">
    <p class="f7u-kicker">RESERVASI / LANGKAH 03</p>
    <h1><?= $isConfirmed ? 'Booking telah dikonfirmasi.' : ($isCancelled ? 'Booking telah dibatalkan.' : ($isPending ? 'Booking berhasil dibuat.' : 'Detail reservasi kamu.')) ?></h1>
    <p class="muted">Informasi berasal dari status sistem. Pembayaran pada proyek ini hanya simulasi, Tidak ada uang yang ditransfer atau ditagihkan.</p>
  </header>
  <div class="f7u-main-grid f7u-receipt-grid">
    <div class="f7u-stack">
      <section class="f7u-card f7u-receipt-identity" aria-labelledby="f7u-code-title">
        <div class="f7u-inline-head"><span class="f7u-kicker">KODE RESERVASI</span><span class="p4c-state p4c-state--<?= e($status) ?>"><?= e(BookingDisplay::status($status)) ?></span></div>
        <h2 id="f7u-code-title" class="checkout-code p4c-code" tabindex="-1"><?= e($booking['booking_code']) ?></h2>
        <button type="button" class="outline p4c-js-button" data-copy-booking="<?= e($booking['booking_code']) ?>" hidden>Salin kode booking</button><span class="p4c-copy-status f7u-helper" role="status" aria-live="polite"></span>
        <div class="f7u-divider"></div>
        <h3><?= e($booking['product_name']) ?></h3>
        <dl class="f7u-facts">
          <div><dt>Periode</dt><dd><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?></dd></div>
          <div><dt>Durasi</dt><dd><?= e((string)$booking['duration_days']) ?> hari inklusif</dd></div>
          <div><dt>Jumlah</dt><dd><?= e((string)$booking['quantity']) ?> unit/paket</dd></div>
          <div><dt>Status pembayaran</dt><dd><?= e(BookingDisplay::payment($payment)) ?> (simulasi)</dd></div>
          <div><dt>Batas pembayaran awal</dt><dd><?= e($expires) ?></dd></div>
          <div><dt>Batas pengembalian</dt><dd><?= e($due) ?></dd></div>
        </dl>
        <div class="f7u-total"><span>Total biaya simulasi</span><strong><?= e(rupiah($booking['total_price'])) ?></strong></div>
      </section>
      <?php require APP_ROOT . '/resources/views/_partials/booking-incident.php'; ?>
      <nav class="f7u-actions" aria-label="Tindakan reservasi">
        <a class="outline" href="<?= e(url('riwayat-sewa')) ?>">Lihat riwayat sewa</a>
        <?php if($pickup): ?><a class="outline" href="<?= e(url('kartu-pengambilan',['id'=>$booking['id']])) ?>">Kartu pengambilan demonstrasi</a><?php endif; ?>
        <?php if(in_array($status,['confirmed','cancellation_pending'],true)): ?><a class="outline" href="<?= e(url('pembatalan',['id'=>$booking['id']])) ?>">Pembatalan / status pengajuan</a><?php endif; ?>
      </nav>
    </div>
    <aside class="f7u-card f7u-next-step" aria-labelledby="f7u-next-title">
      <p class="f7u-kicker">LANGKAH BERIKUTNYA</p>
      <?php if ($isPending): ?>
        <h2 id="f7u-next-title">Selesaikan pembayaran simulasi.</h2>
        <p>Booking <strong>menunggu pembayaran simulasi</strong>. Batas awal simulasi: <strong><?= e($expires) ?></strong>. Sistem mengecek ulang tenggat sebelum konfirmasi.</p>
        <form method="post" action="<?= e(url('pembayaran-simulasi')) ?>" data-f7u-submit>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="booking_id" value="<?= e((string)$booking['id']) ?>">
          <button class="primary f7u-full-button" type="submit" data-default-label="Konfirmasi pembayaran simulasi">Konfirmasi pembayaran simulasi</button>
          <span class="f7u-helper" aria-live="polite" data-f7u-submit-status>Belum ada uang yang ditagihkan.</span>
        </form>
      <?php elseif ($isConfirmed): ?>
        <h2 id="f7u-next-title">Siapkan pengambilan.</h2><p role="status">Booking terkonfirmasi. Lihat kartu pengambilan demonstrasi dan ikuti verifikasi fisik dari Staff.</p>
        <a class="primary f7u-full-button" href="<?= e(url('kartu-pengambilan',['id'=>$booking['id']])) ?>">Lihat kartu pengambilan</a>
      <?php elseif ($isCancelled): ?>
        <h2 id="f7u-next-title">Reservasi tidak aktif.</h2><p role="status">Booking dibatalkan. Jika masih membutuhkan perlengkapan, periksa tanggal dan stok lagi sebelum membuat booking baru.</p>
        <a class="primary f7u-full-button" href="<?= e(url('katalog')) ?>">Cari perlengkapan baru</a>
      <?php else: ?>
        <h2 id="f7u-next-title">Pantau status booking.</h2><p role="status">Status saat ini: <?= e(BookingDisplay::status($status)) ?>. Tidak tersedia pembayaran simulasi ulang untuk status ini.</p>
        <a class="primary f7u-full-button" href="<?= e(url('riwayat-sewa')) ?>">Kembali ke riwayat</a>
      <?php endif; ?>
      <div class="f7u-inline-note"><strong>Jam operasional</strong><p>08.00–17.00 WIB. Pengembalian hingga 18.00 WIB hanya dengan janji khusus.</p></div>
    </aside>
  </div>
</div>
