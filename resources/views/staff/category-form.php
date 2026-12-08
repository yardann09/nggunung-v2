<?php $editing=!empty($category['id']); ?>
<div class="wrap page-content manage-page"><a class="f7w-back-button" href="<?= e(url('kategori')) ?>">← Daftar kategori</a>
<div class="manage-form-wrap"><p class="eyebrow">OPERASIONAL · KATEGORI</p><h1><?= $editing?'Ubah kategori':'Kategori baru' ?></h1>
<?php foreach(($errors??[]) as $msg): ?><div role="alert" class="notice"><?= e($msg) ?></div><?php endforeach; ?>
<form method="post" action="<?= e(url('kategori-simpan')) ?>" class="manage-form">
<input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
<?php if($editing): ?><input type="hidden" name="id" value="<?= e($category['id']) ?>"><?php endif; ?>
<div><label for="cat-name">Nama kategori</label><input id="cat-name" name="name" required minlength="2" maxlength="100" value="<?= e($category['name']??'') ?>"></div>
<div><label for="cat-desc">Deskripsi (opsional)</label><textarea id="cat-desc" name="description" maxlength="10000" rows="4"><?= e($category['description']??'') ?></textarea></div>
<div><label for="cat-active">Status kategori</label><select id="cat-active" name="is_active"><option value="1" <?= (string)($category['is_active']??1)==='1'?'selected':'' ?>>Aktif</option><option value="0" <?= (string)($category['is_active']??1)==='0'?'selected':'' ?>>Nonaktif</option></select><p class="manage-help">Kategori dengan produk aktif tidak dapat dinonaktifkan.</p></div>
<div class="manage-actions"><button class="primary" type="submit">Simpan kategori</button><a class="outline" href="<?= e(url('kategori')) ?>">Batal</a></div></form></div></div>
