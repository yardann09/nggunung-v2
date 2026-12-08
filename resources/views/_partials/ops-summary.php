<?php /** @var array<string,mixed> $dashboard */ ?>
<section class="ops-summary" aria-label="Ringkasan data operasional">
  <div class="ops-section-heading"><h2>Ringkasan operasional</h2><span>Diambil <?= e($dashboard['generatedAt']) ?></span></div>
  <div class="ops-kpi-grid">
    <div class="ops-kpi"><p>Mulai sewa hari ini</p><strong><?= (int)$dashboard['startToday'] ?></strong><span>Booking terkonfirmasi/berjalan · <?= e($dashboard['today']) ?></span></div>
    <div class="ops-kpi"><p>Pembatalan menunggu</p><strong><?= (int)$dashboard['waitingCancel'] ?></strong><span>Seluruh pengajuan berstatus pending</span></div>
    <div class="ops-kpi"><p>Booking dibuat</p><strong><?= (int)$dashboard['booked30'] ?></strong><span>30 hari kalender terakhir</span></div>
    <div class="ops-kpi"><p>Nilai booking simulasi lunas</p><strong class="ops-money"><?= e(rupiah((int)$dashboard['paid30'])) ?></strong><span>30 hari · bukan pendapatan uang nyata</span></div>
  </div>
</section>
