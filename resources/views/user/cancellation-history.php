<?php $labels=['pending'=>'Menunggu keputusan','approved'=>'Disetujui','rejected'=>'Ditolak']; ?>
<div class="wrap page-content f7u f7u-cancellation phase5b">
  <header class="f7u-page-heading"><p class="f7u-kicker">AREA PENYEWA / PEMBATALAN</p><h1>Status permohonan.</h1><p class="muted">Pantau keputusan pembatalan yang benar-benar dicatat untuk booking akunmu.</p></header>
  <?php $activeUserPage='cancel';require APP_ROOT.'/resources/views/components/user-nav.php'; ?>
  <?php if($notice):?><div class="f7u-notice f7u-notice--success" role="status"><?= e($notice) ?></div><?php endif; ?>
  <?php if(!$rows):?>
    <section class="f7u-card f7u-empty" role="status"><img src="assets/images/gear-illustration-placeholder.svg" alt="" width="150" height="120" loading="lazy"><div><h2>Belum ada permohonan.</h2><p>Jika ingin mengajukan pembatalan, buka booking terkonfirmasi melalui Riwayat Sewa.</p><a class="primary" href="<?= e(url('riwayat-sewa')) ?>">Lihat riwayat sewa</a></div></section>
  <?php else: ?>
    <div class="f7u-booking-list">
      <?php foreach($rows as $r): ?>
        <article class="f7u-card f7u-request">
          <div><p class="f7u-kicker"><?= e($r['booking_code']) ?></p><h2><?= e($r['product_name']) ?></h2>
            <p class="f7u-helper">Diajukan <?= e((string)$r['requested_at']) ?> UTC</p></div>
          <div><span class="p4c-state"><?= e($labels[$r['status']]??$r['status']) ?></span><p><strong>Alasan:</strong> <?= e($r['reason']) ?></p>
            <?php if($r['review_note']):?><p>Catatan petugas: <?= e($r['review_note']) ?></p><?php endif; ?>
            <a class="outline" href="<?= e(url('pembatalan',['id'=>(int)$r['booking_id']])) ?>">Lihat booking</a></div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
