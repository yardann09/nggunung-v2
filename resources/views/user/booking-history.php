<?php
use App\Services\BookingDisplay;
$selectedStatus = $selectedStatus ?? '';
$filterOptions = [''=>'Semua status','pending'=>'Menunggu pembayaran','confirmed'=>'Terkonfirmasi','cancellation_pending'=>'Pembatalan diproses','ongoing'=>'Sedang disewa','completed'=>'Selesai','cancelled'=>'Dibatalkan'];
?>
<div class="wrap page-content f7u f7u-history p4c-page">
  <header class="f7u-page-heading"><p class="f7u-kicker">AREA PENYEWA / RIWAYAT</p><h1>Jejak perjalananmu.</h1><p class="muted">Setiap reservasi yang dibuat melalui akun ini, dengan status yang dibaca dari database.</p></header>
  <?php $activeUserPage='history'; require APP_ROOT . '/resources/views/components/user-nav.php'; ?>
  <section class="f7u-card f7u-filter-card" aria-labelledby="history-filter-title">
    <div><h2 id="history-filter-title">Temukan reservasi</h2><p class="f7u-helper">Filter status menampilkan seluruh booking yang cocok, termasuk halaman berikutnya.</p><a class="f7u-helper" href="<?= e(url('pembatalan-saya')) ?>">Lihat status pembatalan</a></div>
    <form action="<?= e(url('riwayat-sewa')) ?>" method="get" class="f7u-filter-form"><input type="hidden" name="r" value="riwayat-sewa">
      <label for="history-status">Status booking</label><select id="history-status" name="status">
        <?php foreach ($filterOptions as $value=>$label): ?><option value="<?= e($value) ?>" <?= $value===$selectedStatus?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select><button type="submit" class="primary">Terapkan filter</button><a href="<?= e(url('riwayat-sewa')) ?>" class="outline">Reset</a>
    </form>
  </section>
  <div class="f7u-section-heading"><h2>Daftar reservasi</h2><span class="muted"><?= e((string)$total) ?> booking<?= $selectedStatus !== '' ? ' dengan status terpilih' : '' ?></span></div>
  <?php if (!$rows): ?>
    <section class="f7u-card f7u-empty" role="status">
      <img src="assets/images/gear-illustration-placeholder.svg" alt="" loading="lazy" width="164" height="124">
      <div><h3><?= $selectedStatus === ''?'Belum ada riwayat sewa':'Belum ada booking dengan status ini' ?></h3>
      <p><?= $selectedStatus === ''?'Booking pertama yang kamu buat akan tampil di sini.':'Coba status lain atau tampilkan semua reservasi.' ?></p>
      <a class="primary" href="<?= e(url($selectedStatus===''?'katalog':'riwayat-sewa')) ?>"><?= $selectedStatus===''?'Jelajahi perlengkapan':'Tampilkan semua booking' ?></a></div>
    </section>
  <?php else: ?>
    <div class="f7u-booking-list">
      <?php foreach ($rows as $row):
        $status=(string)$row['status'];
        $late=BookingDisplay::expiredPending($row);
        $pickup=BookingDisplay::pickupAllowed($row);
      ?>
        <article class="f7u-booking-row">
          <div class="f7u-booking-main">
            <p class="f7u-kicker"><?= e($row['booking_code']) ?></p>
            <h3><?= e($row['product_name']) ?></h3>
            <p class="muted"><?= e($row['start_date']) ?> – <?= e($row['end_date']) ?> <span aria-hidden="true">·</span> <?= e((string)$row['duration_days']) ?> hari inklusif <span aria-hidden="true">·</span> <?= e((string)$row['quantity']) ?> unit/paket</p>
            <?php $inc = ($incidentSummaries ?? [])[(int)$row['id']] ?? null; if ($inc): ?><span class="incident-badge"><?= e(trim(($inc['damaged'] ? $inc['damaged'].' unit rusak ' : '').($inc['missing'] ? $inc['missing'].' unit hilang' : ''))) ?><?= $inc['open_replacement'] ? ' · wajib diganti' : '' ?></span><?php endif; ?>
            <?php if ($late): ?><p class="f7u-helper" role="status">Batas pembayaran simulasi telah lewat. Periksa status terbaru pada detail booking.</p><?php endif; ?>
          </div>
          <div class="f7u-booking-meta"><span class="p4c-state p4c-state--<?= e($status) ?>"><?= e(BookingDisplay::status($status)) ?></span>
            <span class="f7u-helper">Pembayaran: <?= e(BookingDisplay::payment((string)$row['payment_status'])) ?> (simulasi)</span><strong><?= e(rupiah($row['total_price'])) ?></strong>
          </div>
          <div class="f7u-booking-actions"><a class="primary" href="<?= e(url('pesanan',['id'=>$row['id']])) ?>">Lihat detail booking</a>
            <?php if (in_array($status,['confirmed','cancellation_pending'],true)): ?><a class="outline" href="<?= e(url('pembatalan',['id'=>$row['id']])) ?>">Pembatalan / pengajuan</a><?php endif; ?>
            <?php if ($pickup): ?><a class="outline" href="<?= e(url('kartu-pengambilan',['id'=>$row['id']])) ?>">Kartu pengambilan</a><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if ($pages>1): ?>
      <nav class="f7u-pagination" aria-label="Navigasi halaman riwayat">
        <?php if ($currentPage > 1): ?><a class="outline" href="<?= e(url('riwayat-sewa',array_filter(['page'=>$currentPage-1,'status'=>$selectedStatus],static fn($v)=>$v!==''))) ?>">← Sebelumnya</a><?php endif; ?>
        <span>Halaman <?= e((string)$currentPage) ?> dari <?= e((string)$pages) ?></span>
        <?php if ($currentPage < $pages): ?><a class="outline" href="<?= e(url('riwayat-sewa',array_filter(['page'=>$currentPage+1,'status'=>$selectedStatus],static fn($v)=>$v!==''))) ?>">Berikutnya →</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
