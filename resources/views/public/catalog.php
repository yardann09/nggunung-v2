<?php
// Fase 7B-4.1: catalog uses registered inventory data only, never fixture content.
$catalogMedia = is_array($media ?? null) ? $media : [];
$hasDates = is_array($dates ?? null);
$isPackageCatalog = ($kind ?? '') === 'package';
$catalogCount = count($products ?? []);
$catalogBaseCount = (int)($catalogBaseCount ?? $catalogCount);
$hasActiveFilters = ($search ?? '') !== '' || ($category ?? '') !== '' || ($kind ?? '') !== '' || ($stockFilter ?? '') !== '';
$resetFilters = array_filter(['start'=>$start ?? '', 'end'=>$end ?? ''], static fn($v) => (string)$v !== '');
$chipContext = ['start'=>$start ?? '', 'end'=>$end ?? '', 'q'=>$search ?? '', 'kind'=>$kind ?? '', 'sort'=>$sort ?? '', 'stock'=>$stockFilter ?? ''];
$chipUrl = static function (string $categoryId) use ($chipContext): string {
    $params = array_filter($chipContext + ['category'=>$categoryId], static fn($v) => (string)$v !== '');
    return url('katalog', $params);
};
?>
<section class="f7c-banner f7c41-banner" aria-labelledby="catalog-title">
  <picture class="f7c-banner-art">
    <source media="(max-width: 700px)" srcset="assets/images/hero-pendaki-mobile-f7b32.webp" width="1086" height="1448">
    <img src="assets/images/hero-pendaki-desktop-f7b32.webp" alt="" width="1939" height="811" decoding="async">
  </picture>
  <div class="wrap f7c-banner-content f7c41-banner-content">
    <p class="f7c-eyebrow">KATALOG PERLENGKAPAN CAMPING</p>
    <h1 id="catalog-title"><?= $isPackageCatalog ? 'Paket yang pas untuk perjalananmu.' : 'Perlengkapan untuk perjalananmu.' ?></h1>
    <p>Pilih tanggal sewa, temukan perlengkapan, lalu periksa ketersediaannya.</p>
  </div>
</section>

<div class="wrap f7c-main f7c41-main">
  <div class="f7c-date-shell f7c41-date-shell">
    <?php require APP_ROOT . '/resources/views/components/date-form.php'; ?>
  </div>

  <section class="f7c41-catalog" aria-labelledby="catalog-section-title">
    <header class="f7c-section-head f7c41-section-head">
      <div>
        <p class="f7c-eyebrow f7c-eyebrow--ink">JELAJAHI KATALOG</p>
        <h2 id="catalog-section-title"><?= $isPackageCatalog ? 'Paket camping' : 'Perlengkapan sewa' ?></h2>
        <p class="muted"><?= $hasDates ? e($dates['days']).' hari sewa, termasuk tanggal mulai dan selesai.' : 'Pilih periode sewa untuk memeriksa ketersediaan setiap alat.' ?></p>
      </div>
      <a class="f7c-btn f7c-btn--soft" href="<?= e(url('aturan-sewa')) ?>">Baca aturan sewa <span aria-hidden="true">→</span></a>
    </header>

    <div class="f7c41-filters" id="filter-katalog">
      <form class="f7c41-filter-form" method="get" action="index.php" role="search" aria-label="Cari dan filter perlengkapan">
        <input type="hidden" name="r" value="katalog">
        <input type="hidden" name="start" value="<?= e($start) ?>">
        <input type="hidden" name="end" value="<?= e($end) ?>">
        <div class="f7c41-search-field">
          <label for="catalog-q">Cari perlengkapan</label>
          <input type="search" id="catalog-q" name="q" maxlength="160" placeholder="Contoh: tenda, carrier, kompor" value="<?= e($search) ?>">
        </div>
        <button class="f7c-btn f7c-btn--primary f7c41-search-button" type="submit" data-filter-submit>Cari <span aria-hidden="true">→</span></button>
        <details class="f7c41-advanced" id="catalog-advanced">
          <summary class="f7c41-advanced-toggle">Filter lainnya <span aria-hidden="true">⌄</span></summary>
          <div class="f7c41-advanced-body">
            <div>
              <label for="catalog-kind">Jenis</label>
              <select id="catalog-kind" name="kind">
                <option value="" <?= $kind===''?'selected':'' ?>>Semua jenis</option>
                <option value="item" <?= $kind==='item'?'selected':'' ?>>Alat satuan</option>
                <option value="package" <?= $kind==='package'?'selected':'' ?>>Paket camping</option>
              </select>
            </div>
            <div>
              <label for="catalog-category">Kategori</label>
              <select id="catalog-category" name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= e($c['id']) ?>" <?= $category === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="catalog-sort">Urutkan</label>
              <select id="catalog-sort" name="sort">
                <option value="name_asc" <?= $sort==='name_asc'?'selected':'' ?>>Nama A-Z</option>
                <option value="name_desc" <?= $sort==='name_desc'?'selected':'' ?>>Nama Z-A</option>
                <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Harga termurah</option>
                <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Harga tertinggi</option>
              </select>
            </div>
            <div>
              <label for="catalog-stock">Status stok</label>
              <select id="catalog-stock" name="stock" <?= !$hasDates?'disabled aria-describedby="catalog-stock-help"':'' ?>>
                <option value="">Semua status</option>
                <option value="available" <?= $stockFilter==='available'?'selected':'' ?>>Hanya tersedia</option>
              </select>
              <?php if (!$hasDates): ?><p class="f7c-help" id="catalog-stock-help">Aktif setelah tanggal sewa dipilih.</p><?php endif; ?>
            </div>
            <div class="f7c41-filter-actions">
              <button class="f7c-btn f7c-btn--primary" type="submit" data-filter-submit>Terapkan filter</button>
              <a class="f7c-btn f7c-btn--outline" href="<?= e(url('katalog', $resetFilters)) ?>">Reset filter</a>
            </div>
          </div>
        </details>
      </form>
      <?php if (!$dbError && count($categories)>0): ?>
        <nav class="f7c41-chips" aria-label="Pilih kategori perlengkapan">
          <span class="f7c41-chip-caption">Kategori</span>
          <a class="f7c41-chip<?= $category===''?' is-current':'' ?>" href="<?= e($chipUrl('')) ?>" <?= $category===''?'aria-current="page"':'' ?>>Semua</a>
          <?php foreach ($categories as $c): ?>
            <a class="f7c41-chip<?= $category === (string)$c['id'] ? ' is-current' : '' ?>" href="<?= e($chipUrl((string)$c['id'])) ?>" <?= $category === (string)$c['id'] ? 'aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
    </div>

    <section class="f7c41-results" aria-labelledby="catalog-results-title">
      <div class="f7c-results-toolbar">
        <h3 id="catalog-results-title">Hasil katalog</h3>
        <?php if (!$dbError): ?><span class="f7c-count" aria-live="polite"><?= $catalogCount ?> pilihan</span><?php endif; ?>
      </div>
      <?php if ($dbError): ?>
        <div class="f7c-state f7c-state--error" role="alert">
          <img src="assets/images/catalog/gear.svg" width="200" height="150" alt="" loading="lazy">
          <div><h3>Katalog belum dapat dimuat</h3><p>Koneksi database sedang bermasalah. Periksa MySQL, kemudian coba lagi. Filter dan tanggal yang kamu pilih tidak hilang.</p><a class="f7c-btn f7c-btn--outline" href="<?= e(url('katalog',$context)) ?>">Coba lagi</a></div>
        </div>
      <?php elseif (!$products): ?>
        <div class="f7c-state" role="status">
          <img src="assets/images/catalog/gear.svg" width="200" height="150" alt="" loading="lazy">
          <div>
            <h3><?= $catalogBaseCount===0 ? 'Belum ada perlengkapan terdaftar' : 'Tidak ada perlengkapan yang cocok' ?></h3>
            <p><?= $catalogBaseCount===0 ? 'Database pengujian ini belum berisi produk. Perlengkapan akan muncul setelah didaftarkan oleh pengelola.' : 'Coba ubah kata pencarian, kategori, atau tanggal sewamu.' ?></p>
            <?php if ($catalogBaseCount>0 || $hasActiveFilters): ?><a class="f7c-btn f7c-btn--outline" href="<?= e(url('katalog', $resetFilters)) ?>">Tampilkan semua jenis</a>
            <?php else: ?><a class="f7c-btn f7c-btn--outline" href="<?= e(url('aturan-sewa')) ?>">Baca cara sewa</a><?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="f7c-products f7c41-products">
          <?php foreach ($products as $product):
            $visual = \App\Services\CatalogDisplay::picture($product, $catalogMedia);
            $pkgCard = \App\Services\CatalogDisplay::packageCard($product, is_array($packageInfo ?? null) ? $packageInfo : [], $catalogMedia);
            $stock = $hasDates ? (int)($available[(int)$product['id']] ?? 0) : null;
            $isUnavailable = $stock !== null && $stock <= 0;
            $detailsUrl = url('produk', array_filter(['id'=>(int)$product['id'], 'start'=>$start, 'end'=>$end, 'q'=>$search, 'kind'=>$kind, 'category'=>$category, 'sort'=>$sort, 'stock'=>$stockFilter], static fn($v) => (string)$v !== ''));
          ?>
            <article class="f7c-card<?= $isUnavailable?' f7c-card--unavailable':'' ?><?= $pkgCard ? ' is-package' : '' ?>">
              <a class="f7c-card-art" href="<?= e($detailsUrl) ?>" aria-label="Lihat detail <?= e($product['name']) ?>">
                <?php if ($pkgCard && $pkgCard['photos']): ?>
                  <?php require APP_ROOT . '/resources/views/_partials/package-art.php'; ?>
                <?php else: ?>
                <img src="<?= e($visual['src']) ?>" alt="<?= e($visual['alt']) ?>" width="800" height="600" loading="lazy" decoding="async">
                <?php if ($visual['illustration']): ?><span class="f7c-illustration-label">Ilustrasi, bukan foto barang</span><?php elseif (\App\Services\CatalogDisplay::photoLabels()['card'] !== ''): ?><span class="f7c-illustration-label"><?= e(\App\Services\CatalogDisplay::photoLabels()['card']) ?></span><?php endif; ?>
                <?php endif; ?>
              </a>
              <div class="f7c-card-body">
                <span class="f7c-kind"><?= ($product['product_type']??'')==='package'?'PAKET CAMPING':'ALAT SATUAN' ?></span>
                <h4><a href="<?= e($detailsUrl) ?>"><?= e($product['name']) ?></a></h4>
                <p class="f7c-card-desc"><?= e($product['description'] ?: 'Informasi perlengkapan dapat dilihat di halaman detail.') ?></p>
                <?php if ($pkgCard && $pkgCard['savings'] > 0): ?><p class="pkg-save">Hemat <strong><?= e(rupiah($pkgCard['savings'])) ?></strong>/hari <span>dibanding sewa satuan</span></p><?php endif; ?>
                <strong class="f7c-price"><?= e(rupiah((int)$product['daily_price'])) ?> <small>/ hari</small></strong>
                <p class="f7c-status <?= $isUnavailable?'f7c-status--empty':($stock!==null?'f7c-status--available':'') ?>">
                  <?= $stock===null?'Pilih tanggal untuk cek stok':($isUnavailable?'Tidak tersedia pada tanggal ini':e($stock.' unit tersedia untuk tanggal pilihan')) ?>
                </p>
                <a class="f7c-btn f7c-btn--outline f7c-card-action" href="<?= e($detailsUrl) ?>">Lihat detail <span aria-hidden="true">→</span></a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <p class="f7c-result-note">Harga dan stok mengikuti data terbaru dari database. Stok baru dialokasikan ketika reservasi berhasil dibuat.</p>
      <?php endif; ?>
    </section>
  </section>
</div>
