<?php
/** @var list<array<string,mixed>> $incidents */
use App\Models\BookingIncident;
if (empty($incidents)) { return; }
?>
<section class="f7u-card incident-card" aria-labelledby="incident-title">
  <p class="f7u-kicker">KONDISI SAAT PENGEMBALIAN</p>
  <h2 id="incident-title">Ada alat yang rusak atau hilang.</h2>
  <p class="muted">Sesuai aturan sewa, penyewa wajib mengganti unit yang hilang atau rusak bila Staff menetapkan kewajiban penggantian. Hubungi kami untuk mengatur penyerahan barang pengganti.</p>
  <?php foreach ($incidents as $inc):
    $incStatus = $inc['replacement_status'] !== null ? (string)$inc['replacement_status'] : null;
    $tone = $incStatus === 'requested' ? 'warn' : ($incStatus === 'received' || $incStatus === 'cancelled' || $inc['maintenance_status'] === 'resolved' ? 'done' : 'info'); ?>
  <div class="incident-row">
    <h3><?= e((string)$inc['product_name']) ?></h3>
    <dl class="f7u-facts">
      <div><dt>Dialokasikan</dt><dd><?= (int)$inc['allocated_units'] ?> unit</dd></div>
      <div><dt>Diterima kembali</dt><dd><?= (int)$inc['returned_units'] ?> unit</dd></div>
      <?php if ((int)$inc['damaged_units'] > 0): ?><div><dt>Rusak</dt><dd><?= (int)$inc['damaged_units'] ?> unit</dd></div><?php endif; ?>
      <?php if ((int)$inc['missing_units'] > 0): ?><div><dt>Hilang</dt><dd><?= (int)$inc['missing_units'] ?> unit</dd></div><?php endif; ?>
      <?php if (!empty($inc['condition_notes'])): ?><div><dt>Catatan Staff</dt><dd><?= e((string)$inc['condition_notes']) ?></dd></div><?php endif; ?>
    </dl>
    <p class="incident-status incident-status--<?= e($tone) ?>" role="status"><?= e(BookingIncident::replacementLabel($incStatus, (int)$inc['missing_units'])) ?></p>
    <?php if (!empty($inc['replacement_reason']) && $incStatus === 'requested'): ?><p class="f7u-helper">Alasan: <?= e((string)$inc['replacement_reason']) ?></p><?php endif; ?>
    <?php if (!empty($inc['replacement_note']) && $incStatus !== 'requested'): ?><p class="f7u-helper">Catatan: <?= e((string)$inc['replacement_note']) ?></p><?php endif; ?>
  </div>
  <?php endforeach; ?>
  <a class="outline" href="<?= e(url('beranda')) ?>#kontak">Hubungi Nggunung.id</a>
</section>
