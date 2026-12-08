<?php
$editing = !empty($product['id']);
$ptype = (string)($product['product_type']??'item');
$smode = (string)($product['stock_mode']??'direct');
$selectedParts=[];
foreach(($parts??[]) as $component) $selectedParts[(string)$component['component_product_id']]=(string)$component['units_per_package'];
?>
<div class="wrap page-content manage-page"><a class="f7w-back-button" href="<?= e(url('inventaris')) ?>">← Daftar alat dan paket</a>
<div class="manage-form-wrap"><p class="eyebrow">OPERASIONAL · INVENTARIS</p><h1><?= $editing?'Ubah perlengkapan':'Tambah perlengkapan' ?></h1>
<p class="muted">Gunakan data alat, harga, dan stok yang benar-benar kamu tetapkan. Kolom status aktif membuat produk terlihat di katalog.</p>
<?php foreach(($errors??[]) as $msg): ?><div class="notice" role="alert"><?= e($msg) ?></div><?php endforeach; ?>
<form method="post" action="<?= e(url('inventaris-simpan')) ?>" class="manage-form">
<input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><?php if($editing): ?><input type="hidden" name="id" value="<?= e($product['id']) ?>"><?php endif; ?>
<div><label for="inv-name">Nama alat / paket</label><input id="inv-name" name="name" required minlength="2" maxlength="150" value="<?= e($product['name']??'') ?>"></div>
<div class="manage-two">
 <div><label for="inv-kind">Jenis produk</label><select id="inv-kind" name="product_type" <?= $editing?'disabled':'' ?>><option value="item" <?= $ptype==='item'?'selected':'' ?>>Alat satuan</option><option value="package" <?= $ptype==='package'?'selected':'' ?>>Paket</option></select><?php if($editing): ?><input type="hidden" name="product_type" value="<?= e($ptype) ?>"><?php endif; ?></div>
 <div><label for="inv-mode">Model stok</label><select id="inv-mode" name="stock_mode" <?= $editing?'disabled':'' ?>><option value="direct" <?= $smode==='direct'?'selected':'' ?>>Stok langsung</option><option value="components" <?= $smode==='components'?'selected':'' ?>>Berdasarkan komponen (khusus paket)</option></select><?php if($editing): ?><input type="hidden" name="stock_mode" value="<?= e($smode) ?>"><?php endif; ?></div>
</div><p class="manage-help">Alat satuan wajib menggunakan stok langsung. Jenis dan model stok dikunci setelah produk dibuat. Untuk paket komponen, isi alat penyusunnya di bawah.</p>
<div class="manage-two">
<div><label for="inv-category">Kategori</label><select id="inv-category" name="category_id"><option value="">Tanpa kategori</option><?php foreach($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= (string)($product['category_id']??'')===(string)$c['id']?'selected':'' ?>><?= e($c['name']) ?><?= (int)$c['is_active']!==1?' (nonaktif)':'' ?></option><?php endforeach; ?></select></div>
<div><label for="inv-status">Status</label><select id="inv-status" name="status"><?php foreach(['draft'=>'Draft (tidak tampil)','active'=>'Aktif (tampil di katalog)','archived'=>'Arsip (tidak tampil)'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($product['status']??'draft')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div></div>
<div><label for="inv-desc">Deskripsi</label><textarea id="inv-desc" name="description" rows="5" maxlength="20000"><?= e($product['description']??'') ?></textarea></div>
<div class="manage-two">
 <div><label for="inv-price">Harga sewa per hari (Rupiah)</label><input id="inv-price" name="daily_price" type="number" min="0" max="1000000000000" step="1" required value="<?= e($product['daily_price']??'') ?>"></div>
 <div><label for="inv-total">Stok total / batas maksimum paket</label><input id="inv-total" name="total_units" type="number" min="0" max="65535" step="1" required value="<?= e($product['total_units']??'') ?>"></div>
</div><p class="manage-help">Stok dalam perawatan: <?= e($product['maintenance_units']??'0') ?> unit (dikelola melalui proses pengembalian di fase berikutnya). Untuk paket berbasis komponen, stok total adalah batas kapasitas paket, bukan tambahan stok fisik.</p>
<div><label for="inv-stock-note">Alasan perubahan stok</label><input id="inv-stock-note" name="stock_note" maxlength="500" value="<?= e($product['stock_note']??'') ?>" placeholder="Misalnya: hasil penghitungan fisik atau penambahan alat"><p class="manage-help">Wajib jika stok total berubah. Disimpan sebagai riwayat pergerakan stok.</p></div>
<fieldset class="manage-components" id="package-components"><legend>Komposisi paket (khusus jenis Paket + model Komponen)</legend>
<p class="manage-help">Pilih alat dan jumlahnya per satu paket. Jika jenis produk bukan Paket Komponen, daftar ini diabaikan. Hindari mengubah komposisi setelah paket memiliki booking aktif.</p>
<?php $entries = array_values($selectedParts); $ids = array_keys($selectedParts); $count=12; for($i=0;$i<$count;$i++): ?>
<div class="manage-two manage-comp-row" data-selected="<?= isset($ids[$i])?'1':'0' ?>"><div><label for="component-<?= $i ?>">Alat komponen <?= $i+1 ?></label><select id="component-<?= $i ?>" name="component_id[]"><option value="">Tidak digunakan</option><?php foreach($items as $item): ?><option value="<?= e($item['id']) ?>" <?= (string)($ids[$i]??'')===(string)$item['id']?'selected':'' ?>><?= e($item['name']) ?><?= $item['status']==='draft'?' (draft)':'' ?></option><?php endforeach; ?></select></div><div><label for="comp-qty-<?= $i ?>">Unit dalam satu paket</label><input id="comp-qty-<?= $i ?>" name="component_qty[]" type="number" min="1" max="65535" step="1" value="<?= e($entries[$i]??'1') ?>"></div></div>
<?php endfor; ?>
<button type="button" id="add-inventory-component" class="outline">Tambah baris komponen</button>
<p class="manage-help">Maksimal <?= $count ?> jenis alat per paket. Pilihan yang sudah tersimpan tidak disembunyikan.</p>
</fieldset>
<div class="manage-actions"><button class="primary" type="submit">Simpan perlengkapan</button><a class="outline" href="<?= e(url('inventaris')) ?>">Batal</a></div></form>
</div></div>
