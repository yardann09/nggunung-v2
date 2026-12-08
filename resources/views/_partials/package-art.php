<?php
/** Mozaik foto isi paket. Butuh $pkgCard (CatalogDisplay::packageCard) dengan 3 foto. */
$pkgNames = implode(', ', array_column($pkgCard['photos'], 'name'));
?>
<span class="pkg-mosaic" role="img" aria-label="Foto contoh isi paket: <?= e($pkgNames) ?>">
  <?php foreach ($pkgCard['photos'] as $pkgPhoto): ?>
    <img src="<?= e($pkgPhoto['src']) ?>" alt="" width="800" height="600" loading="lazy" decoding="async">
  <?php endforeach; ?>
</span>
<span class="pkg-badge">Paket · <?= e($pkgCard['unit_count']) ?> alat</span>
<?php if ($pkgCard['more'] > 0): ?><span class="pkg-more">+<?= e($pkgCard['more']) ?> jenis lain</span><?php endif; ?>
