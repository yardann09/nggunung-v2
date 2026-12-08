<?php /** Dashboard Admin. Semua metrik dan grafik berasal dari model, tidak disisipkan nilai contoh. */ ?>
<div class="wrap page-content f7w-dashboard ops-dashboard ops-workspace ops-workspace--admin" data-operations-dashboard="admin">
  <header class="f7w-intro">
    <div class="f7w-intro-copy"><p class="f7w-eyebrow">ADMIN / RINGKASAN USAHA</p><h1>Dashboard usaha</h1><p>Pantau aktivitas penyewaan, pembatalan, dan inventaris. Nilai transaksi yang ditampilkan merupakan simulasi, bukan pembayaran riil.</p></div>
    <div class="f7w-actions"><a class="f7w-main-action" href="<?= e(url('inventaris')) ?>">Kelola inventaris ↗</a><a class="f7w-secondary-action" href="<?= e(url('pembatalan-antrean')) ?>">Antrean pembatalan</a><a class="f7w-secondary-action" href="<?= e(url('staff-dashboard')) ?>">Buka area Staff</a></div>
  </header>
  <?php if ($dashboardError || $dashboard === null): ?>
    <section class="f7w-message" role="alert"><h2>Laporan belum dapat dimuat</h2><p>Periksa koneksi database lalu muat ulang halaman. Tidak ada angka atau tren perkiraan yang ditampilkan.</p><div class="f7w-actions"><a class="f7w-secondary-action" href="<?= e(url('admin-dashboard')) ?>">Coba muat ulang</a></div></section>
  <?php else: ?>
    <section class="f7w-section" id="admin-summary" aria-labelledby="admin-summary-title">
      <div class="f7w-section-header"><div><h2 id="admin-summary-title">Gambaran penyewaan</h2><p>Angka berasal dari transaksi yang tersimpan dalam database.</p></div><span class="f7w-meta">Pembaruan <?= e($dashboard['generatedAt']) ?></span></div>
      <?php $kpiItems=[
        ['label'=>'Booking dibuat','value'=>(string)(int)$dashboard['booked30'],'description'=>'30 hari kalender terakhir','priority'=>true],
        ['label'=>'Nilai booking simulasi lunas','value'=>rupiah((int)$dashboard['paid30']),'description'=>'30 hari · bukan kas yang diterima','money'=>true],
        ['label'=>'Pembatalan menunggu','value'=>(string)(int)$dashboard['waitingCancel'],'description'=>'Pengajuan pending seluruh waktu'],
        ['label'=>'Mulai sewa hari ini','value'=>(string)(int)$dashboard['startToday'],'description'=>'Terkonfirmasi/berjalan · '.$dashboard['today']],
      ]; require __DIR__.'/../_partials/ops-role-kpis.php'; ?>
    </section>
    <?php
      $periods = \App\Models\OperationsDashboard::PERIODS;
      $currentPeriod = $dashboard['period'] ?? '7h';
      $bookingsSeries = $dashboard['bookingsSeries'] ?? $dashboard['bookings7'];
      $cancelSeries = $dashboard['cancellationsSeries'] ?? $dashboard['cancellations7'];
      $periodLabel = $dashboard['periodLabel'] ?? '7 hari terakhir · per hari';
    ?>
    <section class="f7w-section" id="admin-trends" aria-labelledby="admin-trends-title">
      <div class="f7w-section-header"><div><h2 id="admin-trends-title">Tren penyewaan</h2><p>Booking dan permohonan pembatalan menurut tanggal WIB; periode tanpa transaksi bernilai nol.</p></div>
        <nav class="period-switch" aria-label="Pilih periode laporan"><?php foreach ($periods as $key => $p): ?><a href="<?= e(url('admin-dashboard', ['periode' => $key])) ?>#admin-trends" <?= $key === $currentPeriod ? 'aria-current="true" class="is-active"' : '' ?>><?= e($p['label']) ?></a><?php endforeach; ?></nav>
      </div>
      <p class="f7w-meta period-caption"><?= e($periodLabel) ?> · data aktual</p>
      <div class="ops-charts<?= $currentPeriod !== '7h' ? ' ops-charts--wide' : '' ?>">
        <?php $series=$bookingsSeries;$chartTitle='Booking dibuat';$chartId='ops-bookings-period';require __DIR__.'/../_partials/ops-chart.php'; ?>
        <?php $series=$cancelSeries;$chartTitle='Permintaan pembatalan';$chartId='ops-cancel-period';require __DIR__.'/../_partials/ops-chart.php'; ?>
      </div>
    </section>
    <section class="f7w-section ops-inventory" id="admin-inventory" aria-labelledby="admin-inventory-title">
      <div class="f7w-section-header"><div><h2 id="admin-inventory-title">Tingkat pemakaian stok</h2><p>Persentase unit-hari yang disewa dibanding kapasitas alat selama periode terpilih. Booking batal dan kedaluwarsa tidak dihitung.</p></div><span class="f7w-meta"><?= e($periodLabel) ?></span></div>
      <?php $util = $dashboard['utilization'] ?? null; if ($util !== null): ?>
        <?php if (!$util): ?>
          <div class="empty"><h3>Belum ada alat aktif</h3><p>Tambahkan perlengkapan aktif agar tingkat pemakaian dapat dihitung.</p><a class="outline ops-empty-link" href="<?= e(url('inventaris')) ?>">Kelola inventaris</a></div>
        <?php else: ?>
          <div class="ops-chart util-chart">
            <div class="ops-bars" role="img" aria-label="Tingkat pemakaian stok: <?= e(implode(', ', array_map(static fn($u) => $u['product_name'].' '.str_replace('.', ',', (string)$u['percent']).' persen', $util))) ?>">
              <?php foreach ($util as $u): $w = $u['percent'] <= 0 ? 0 : ($u['percent'] < 2.5 ? 1 : (int)(round($u['percent'] / 5) * 5)); $pctText = $u['percent'] >= 10 || $u['percent'] == 0 ? (string)(int)round($u['percent']) : str_replace('.', ',', number_format((float)$u['percent'], 1)); ?>
                <div class="ops-bar-row util-row"><span class="ops-bar-label"><?= e($u['product_name']) ?></span><div class="ops-bar-track"><span class="ops-bar-fill ops-w-<?= $w ?>"></span></div><strong><?= e($pctText) ?>%</strong></div>
              <?php endforeach; ?>
            </div>
            <p class="ops-note">Rumus: unit × hari tersewa ÷ (total unit × <?= (int)($dashboard['periodDays'] ?? 7) ?> hari). Termasuk unit yang dipakai lewat paket.</p>
          </div>
        <?php endif; ?>
      <?php endif; ?>
      <h3 class="util-today-title">Alokasi hari ini · <?= e($dashboard['today']) ?></h3>
      <?php if (!$dashboard['inventoryToday']): ?>
        <div class="empty"><h3>Belum ada inventaris alat</h3><p>Produk aktif dan total unit akan tampil setelah dicatat dalam database.</p><a class="outline ops-empty-link" href="<?= e(url('inventaris')) ?>">Kelola inventaris</a></div>
      <?php else: ?>
        <div class="ops-table-scroll" tabindex="0" role="region" aria-label="Tabel alokasi inventaris hari ini, geser horizontal bila diperlukan"><table class="ops-table rtable">
          <thead><tr><th scope="col">Perlengkapan</th><th scope="col">Total unit</th><th scope="col">Dialokasikan hari ini</th><th scope="col">Perawatan</th></tr></thead>
          <tbody><?php foreach($dashboard['inventoryToday'] as $inv): ?><tr><th scope="row"><?= e($inv['product_name']) ?></th><td data-label="Total unit"><?= (int)$inv['total_units'] ?></td><td data-label="Dialokasikan hari ini"><?= (int)$inv['allocated_today'] ?></td><td data-label="Perawatan"><?= (int)$inv['maintenance_units'] ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
      <p class="ops-note">Dialokasikan berarti ditahan untuk booking relevan hari ini, bukan seluruhnya sudah diserahkan.</p>
    </section>
    <section class="f7w-section" aria-labelledby="admin-activity-title"><div class="f7w-section-header"><div><h2 id="admin-activity-title">Aktivitas terkini</h2><p>Booking terbaru dan permohonan pembatalan yang tercatat.</p></div><a class="f7w-link" href="#admin-inventory">Lihat pemakaian stok ↑</a></div><?php require __DIR__.'/../_partials/ops-bookings.php'; ?></section>
  <?php endif; ?>
  <section class="f7w-section" aria-labelledby="admin-tools-title"><div class="f7w-section-header"><div><h2 id="admin-tools-title">Kelola usaha</h2><p>Pintasan ke fungsi manajemen yang sudah memiliki route dan hak akses.</p></div></div>
    <div class="f7w-quick-grid">
      <a class="f7w-quick-link" href="<?= e(url('inventaris')) ?>"><strong>Produk, paket & stok</strong><span>Kelola daftar perlengkapan dan stok total tanpa mengganggu alokasi booking.</span><span class="f7w-quick-arrow">Buka inventaris ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('kategori')) ?>"><strong>Kategori</strong><span>Atur kelompok perlengkapan pada katalog.</span><span class="f7w-quick-arrow">Kelola kategori ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('artikel-kelola')) ?>"><strong>Artikel & panduan</strong><span>Periksa konten yang diterbitkan ke publik.</span><span class="f7w-quick-arrow">Buka artikel ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('akun-kelola')) ?>"><strong>Manajemen akun</strong><span>Kelola akun Admin, Staff, dan User beserta statusnya.</span><span class="f7w-quick-arrow">Manajemen akun ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('audit-aktivitas')) ?>"><strong>Catatan tindakan petugas</strong><span>Tinjau seluruh tindakan Staff dan Admin yang tercatat.</span><span class="f7w-quick-arrow">Lihat audit ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('perawatan-kelola')) ?>"><strong>Perawatan alat</strong><span>Lihat alat tidak layak sewa dan status pemeriksaan.</span><span class="f7w-quick-arrow">Lihat perawatan ↗</span></a>
    </div>
  </section>
</div>
