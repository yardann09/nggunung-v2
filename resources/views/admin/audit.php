<?php
use App\Models\StaffAudit;
use App\Services\BookingDisplay;
$source = $source ?? ''; $actorId = $actorId ?? 0; $officers = $officers ?? [];
?>
<div class="wrap page-content p5c23-space">
<a class="f7w-back-button" href="<?= e(url('akun-kelola')) ?>">← Manajemen akun</a>
<header class="p5c23-heading"><span class="eyebrow">ADMIN / AUDIT</span><h1>Catatan tindakan petugas</h1><p>Semua tindakan Staff dan Admin yang tercatat di database: serah-terima dan pengembalian alat, keputusan pembatalan, perubahan stok, perawatan, katalog, artikel, dan akun. Waktu ditampilkan dalam WIB.</p></header>
<section class="p5c23-panel">
  <form method="get" action="index.php" class="p5c23-inline audit-filter">
    <input type="hidden" name="r" value="audit-aktivitas">
    <div class="audit-field audit-field--wide"><label for="audit-q">Cari tindakan, petugas, atau kode booking</label><input id="audit-q" type="search" name="q" maxlength="60" value="<?= e($search) ?>"></div>
    <div class="audit-field"><label for="audit-source">Jenis</label><select id="audit-source" name="sumber"><?php foreach (StaffAudit::SOURCES as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $source ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="audit-field"><label for="audit-actor">Petugas</label><select id="audit-actor" name="petugas"><option value="">Semua petugas</option><?php foreach ($officers as $o): ?><option value="<?= (int)$o['id'] ?>" <?= (int)$o['id'] === $actorId ? 'selected' : '' ?>><?= e($o['name']) ?> (<?= $o['role'] === 'admin' ? 'Admin' : 'Staff' ?>)</option><?php endforeach; ?></select></div>
    <div class="audit-actions"><button class="outline" type="submit">Terapkan</button><a href="<?= e(url('audit-aktivitas')) ?>">Reset</a></div>
  </form>
<?php if(!$rows): ?><div class="empty"><h2>Belum ada aktivitas</h2><p>Tidak ada tindakan petugas yang cocok dengan filter ini. Sistem tidak membuat riwayat contoh.</p></div><?php else: ?>
<div class="p5c23-table-scroll" tabindex="0" role="region" aria-label="Tabel catatan tindakan petugas"><table class="p5c23-table audit-table rtable"><thead><tr><th scope="col">Waktu (WIB)</th><th scope="col">Petugas</th><th scope="col">Tindakan</th><th scope="col">Objek</th><th scope="col">Rincian</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr>
  <td data-label="Waktu"><?= e(BookingDisplay::timeWib((string)$r['created_at'])) ?></td>
  <th scope="row"><?= e($r['actor_name']) ?><small class="audit-role"><?= $r['actor_role'] === 'admin' ? 'Admin' : ($r['actor_role'] === 'staff' ? 'Staff' : 'User') ?></small></th>
  <td data-label="Tindakan"><?= e(StaffAudit::label((string)$r['action'])) ?></td>
  <td data-label="Objek"><?= e(StaffAudit::target((string)$r['target_type'], (string)$r['target_label'], $r['details'] ?? null)) ?></td>
  <td data-label="Rincian" class="audit-details"><?= e(StaffAudit::details($r['details'] ?? null)) ?></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?><p class="muted">Ditampilkan maksimal 200 tindakan terbaru. Tindakan penyewa sendiri (membuat booking, membayar, mengajukan pembatalan) tidak termasuk di sini.</p></section>
</div>
