<?php /** @var array<string,mixed> $dashboard */ ?>
<section class="ops-activity" aria-label="Aktivitas operasional">
  <div class="ops-activity-main" id="ops-recent-bookings">
    <div class="ops-section-heading"><h2>Booking terbaru</h2><span>Maksimal 10 transaksi</span></div>
    <?php if (!$dashboard['recent']): ?>
      <div class="empty"><h3>Belum ada booking</h3><p>Transaksi akan muncul setelah penyewa membuat booking. Tidak ada transaksi contoh.</p></div>
    <?php else: ?>
      <div class="ops-table-scroll"><table class="ops-table rtable">
        <thead><tr><th scope="col">Kode</th><th scope="col">Produk</th><th scope="col">Jumlah</th><th scope="col">Tanggal sewa</th><th scope="col">Status</th></tr></thead>
        <tbody><?php foreach ($dashboard['recent'] as $booking): ?>
          <tr><th scope="row"><?= e($booking['booking_code']) ?></th><td data-label="Produk"><?= e($booking['product_name']) ?></td><td data-label="Jumlah"><?= (int)$booking['quantity'] ?></td><td data-label="Tanggal sewa"><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?></td><td data-label="Status"><span class="ops-status"><?= e(\App\Services\BookingDisplay::status((string)$booking['status'])) ?></span></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
  <aside class="ops-activity-aside" id="ops-pending-cancellations" aria-labelledby="ops-cancel-heading">
    <div class="ops-section-heading"><h2 id="ops-cancel-heading">Antrean pembatalan</h2><span>Baca-saja</span></div>
    <?php if (!$dashboard['pending']): ?>
      <div class="empty"><h3>Tidak ada pengajuan menunggu</h3><p>Permohonan baru akan muncul di sini.</p></div>
    <?php else: ?>
      <ul class="ops-cancel-list">
      <?php foreach ($dashboard['pending'] as $request): ?>
        <li><strong><?= e($request['booking_code']) ?></strong><span><?= e($request['product_name']) ?></span><small>Menunggu keputusan Staff</small></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </aside>
</section>
