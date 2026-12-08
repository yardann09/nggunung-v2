<?php
/** Dashboard Staff. Semua angka dibaca dari OperationsDashboard::overview(). */
?>
<div class="wrap page-content f7w-dashboard ops-dashboard ops-workspace ops-workspace--staff" data-operations-dashboard="staff">
  <header class="f7w-intro">
    <div class="f7w-intro-copy">
      <p class="f7w-eyebrow">STAFF / PRIORITAS HARI INI</p>
      <h1>Operasional hari ini</h1>
      <p>Pantau booking masuk, serah-terima, pembatalan, dan kondisi alat dalam satu ruang kerja. Setiap tindakan diverifikasi di server.</p>
    </div>
    <div class="f7w-actions"><a class="f7w-main-action" href="<?= e(url('operasional')) ?>">Proses booking ↗</a><a class="f7w-secondary-action" href="<?= e(url('pembatalan-antrean')) ?>">Tinjau pembatalan</a></div>
  </header>
  <?php if ($dashboardError || $dashboard === null): ?>
    <section class="f7w-message" role="alert"><h2>Data operasional belum dapat dimuat</h2><p>Periksa koneksi database lalu muat ulang halaman. Tidak ada data perkiraan yang ditampilkan.</p><div class="f7w-actions"><a class="f7w-secondary-action" href="<?= e(url('staff-dashboard')) ?>">Coba muat ulang</a></div></section>
  <?php else: ?>
    <section class="f7w-section" id="staff-summary" aria-labelledby="staff-summary-title">
      <div class="f7w-section-header"><div><h2 id="staff-summary-title">Yang perlu dipantau</h2><p>Ringkasan aktivitas operasional dan booking terbaru.</p></div><span class="f7w-meta">Pembaruan <?= e($dashboard['generatedAt']) ?></span></div>
      <?php $kpiItems = [
        ['label'=>'Mulai sewa hari ini','value'=>(string)(int)$dashboard['startToday'],'description'=>'Booking terkonfirmasi/berjalan · '.$dashboard['today'],'priority'=>true],
        ['label'=>'Pembatalan menunggu','value'=>(string)(int)$dashboard['waitingCancel'],'description'=>'Pengajuan belum diputuskan'],
        ['label'=>'Booking dibuat','value'=>(string)(int)$dashboard['booked30'],'description'=>'30 hari kalender terakhir'],
        ['label'=>'Nilai booking simulasi lunas','value'=>rupiah((int)$dashboard['paid30']),'description'=>'30 hari · bukan kas yang diterima','money'=>true],
      ]; require __DIR__.'/../_partials/ops-role-kpis.php'; ?>
    </section>
    <section class="f7w-section" aria-labelledby="staff-queue-title">
      <div class="f7w-section-header"><div><h2 id="staff-queue-title">Antrean kerja</h2><p>Booking terbaru dan pengajuan pembatalan; periksa detail melalui menu operasional.</p></div><a class="f7w-link" href="#ops-recent-bookings">Lihat booking terbaru ↓</a></div>
      <?php require __DIR__.'/../_partials/ops-bookings.php'; ?>
    </section>
  <?php endif; ?>
  <section class="f7w-section" aria-labelledby="staff-shortcuts">
    <div class="f7w-section-header"><div><h2 id="staff-shortcuts">Lanjutkan pekerjaan</h2><p>Semua pintasan menuju modul yang sudah tersedia; tidak ada menu kosong.</p></div></div>
    <div class="f7w-quick-grid">
      <a class="f7w-quick-link" href="<?= e(url('operasional')) ?>"><strong>Pengambilan & pengembalian</strong><span>Periksa jadwal, kondisi, dan status booking sebelum serah-terima.</span><span class="f7w-quick-arrow">Buka antrean ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('pembatalan-antrean')) ?>"><strong>Permohonan pembatalan</strong><span>Proses pengajuan sesuai ketentuan dan hak akses Staff.</span><span class="f7w-quick-arrow">Periksa pengajuan ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('perawatan-kelola')) ?>"><strong>Pemeriksaan kondisi</strong><span>Tinjau alat yang sedang dalam perawatan sebelum disewakan kembali.</span><span class="f7w-quick-arrow">Kelola perawatan ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('inventaris')) ?>"><strong>Inventaris perlengkapan</strong><span>Periksa stok total dan status ketersediaan barang.</span><span class="f7w-quick-arrow">Buka inventaris ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('kategori')) ?>"><strong>Kelola kategori</strong><span>Jaga pengelompokan perlengkapan agar katalog mudah dipakai.</span><span class="f7w-quick-arrow">Lihat kategori ↗</span></a>
      <a class="f7w-quick-link" href="<?= e(url('artikel-kelola')) ?>"><strong>Kelola artikel</strong><span>Terbitkan panduan yang sudah diperiksa isinya.</span><span class="f7w-quick-arrow">Lihat artikel ↗</span></a>
    </div>
  </section>
</div>
