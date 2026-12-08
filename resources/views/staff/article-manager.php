<div class="wrap page-content phase5c reading-wide">
  <a class="f7w-back-button" href="<?= e(url($user['role']==='admin'?'admin-dashboard':'staff-dashboard')) ?>">← Dashboard <?= e(ucfirst($user['role'])) ?></a>
  <header class="p5c-title"><div><span class="eyebrow">KONTEN / PANDUAN</span><h1>Kelola artikel</h1><p class="muted">Kelola panduan camping. Hanya artikel terbit yang tampil untuk pengunjung.</p></div><a class="primary" href="<?= e(url('artikel-form')) ?>">Tambah artikel</a></header>
  <?php if($flash): ?><div class="p5c-notice" role="status"><?= e($flash) ?></div><?php endif; ?>
  <?php if(!empty($failure)): ?><p role="alert" class="p5c23-message is-error"><strong>Tindakan ditolak.</strong> <?= e($failure) ?></p><?php endif; ?>
  <?php if(!$rows): ?>
    <div class="empty"><h2>Belum ada artikel</h2><p>Tulis artikel pertama sebagai draf, lalu terbitkan setelah ditinjau.</p><a class="outline" href="<?= e(url('artikel-form')) ?>">Buat artikel pertama</a></div>
  <?php else: ?>
    <div class="p5c-table-scroll" tabindex="0" role="region" aria-label="Tabel daftar artikel, geser horizontal jika diperlukan">
      <table class="p5c-table"><thead><tr><th scope="col">Judul</th><th scope="col">Status</th><th scope="col">Penulis</th><th scope="col">Terakhir diperbarui</th><th scope="col">Tindakan</th></tr></thead><tbody>
      <?php foreach($rows as $row): ?>
        <tr><th scope="row"><strong><?= e($row['title']) ?></strong><small><?= e($row['slug']) ?></small></th><td><?= e(match($row['status']){'published'=>'Terbit','archived'=>'Arsip',default=>'Draf'}) ?></td><td><?= e($row['author_name']??'—') ?></td><td><?= e($row['updated_at']) ?></td><td class="p5c-actions"><a class="outline" href="<?= e(url('artikel-form',['id'=>$row['id']])) ?>">Ubah</a><?php if($row['status']!=='archived'): ?><form method="post" action="<?= e(url('artikel-arsip')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="p5c-archive-confirm"><input type="checkbox" name="confirm_archive" value="1" required> Konfirmasi arsip</label><button class="outline" type="submit">Arsipkan</button></form><?php endif; ?><?php if($user['role']==='admin' && $row['status']!=='published'): ?><form method="post" action="<?= e(url('artikel-hapus')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="p5c-archive-confirm"><input type="checkbox" name="confirm_delete" value="1" required> Konfirmasi hapus</label><button class="danger-outline" type="submit">Hapus permanen</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
  <?php endif; ?>
  <p class="p5c-footnote">Daftar dibatasi 150 artikel terbaru. Artikel terbit diarsipkan terlebih dahulu agar tautan publik tidak hilang tiba-tiba. Admin dapat menghapus permanen artikel draf atau arsip; jejak penghapusan tetap tercatat di audit aktivitas.</p>
</div>
