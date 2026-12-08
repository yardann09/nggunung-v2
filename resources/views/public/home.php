<?php
// Fase 7B: visual homepage only. Product details, prices and availability stay database-owned.
$homeCategories = is_array($categories ?? null) ? $categories : [];
$homeProducts = is_array($products ?? null) ? $products : [];
// Unggulan: produk berfoto, lalu paket dan tenda; produk tanpa unit tidak ditonjolkan.
$homeMedia = $media ?? [];
$homeScore = static function (array $p) use ($homeMedia): int {
    return (!empty($homeMedia[(int)$p['id']]) ? 4 : 0) + (($p['product_type'] ?? '') === 'package' ? 2 : 0)
        + (stripos((string)$p['name'], 'tenda') !== false ? 1 : 0);
};
$homeProducts = array_values(array_filter($homeProducts, static fn(array $p): bool => (int)($p['total_units'] ?? 0) > 0));
usort($homeProducts, static fn(array $a, array $b): int => [$homeScore($b), $a['name']] <=> [$homeScore($a), $b['name']]);
?>
<section class="immersive-hero f7-hero" aria-labelledby="hero-title">
  <picture class="f7-hero-picture">
    <source media="(max-width: 720px)" srcset="assets/images/hero-pendaki-mobile-f7b32.webp" width="1086" height="1448">
    <img class="hero-art" src="assets/images/hero-pendaki-desktop-f7b32.webp" alt="" width="1939" height="811" fetchpriority="high" decoding="async">
  </picture>
  <div class="hero-inner wrap">
    <p class="f7-eyebrow">PERSEWAAN PERLENGKAPAN CAMPING</p>
    <h1 id="hero-title">Siapkan<br>perjalananmu.</h1>
    <p class="f7-hero-lead">Pilih perlengkapan untuk perjalanan berikutnya. Tentukan tanggal sewa, cek ketersediaan, lalu pesan dengan langkah yang jelas.</p>
    <div class="f7-hero-actions">
      <a class="primary hero-cta" href="#rencana-sewa" id="plan-rental">Rencanakan Sewamu <span aria-hidden="true">→</span></a>
      <a class="f7-hero-secondary" href="<?= e(url('katalog')) ?>">Jelajahi katalog</a>
    </div>
  </div>
  <nav class="f7-hero-guide wrap" aria-label="Jalur cepat di Beranda">
    <a href="<?= e(url('katalog')) ?>"><svg class="f7-guide-icon" aria-hidden="true" viewBox="0 0 32 32" fill="none"><path d="M3 25 16 6 29 25H3Z"/><path d="m10 25 6-10 6 10M16 15V25"/></svg><strong>Sewa alat</strong><small>Lihat perlengkapan</small></a>
    <a href="<?= e(url('katalog',['kind'=>'package'])) ?>"><svg class="f7-guide-icon" aria-hidden="true" viewBox="0 0 32 32" fill="none"><path d="m16 3 12 7-12 7L4 10 16 3ZM4 10v13l12 7 12-7V10M16 17v13"/></svg><strong>Paket camping</strong><small>Pilih paket sewa</small></a>
    <a href="<?= e(url('aturan-sewa')) ?>"><svg class="f7-guide-icon" aria-hidden="true" viewBox="0 0 32 32" fill="none"><path d="M16 27V7C10 3 6 4 3 5v21c4-2 8-1 13 1ZM16 27V7c6-4 10-3 13-2v21c-4-2-8-1-13 1Z"/></svg><strong>Cara sewa</strong><small>Ketentuan reservasi</small></a>
    <a href="<?= e(url('cek-booking')) ?>"><svg class="f7-guide-icon" aria-hidden="true" viewBox="0 0 32 32" fill="none"><rect x="4" y="7" width="24" height="22" rx="3"/><path d="M10 3v8M22 3v8M4 14h24m-16 7 3 3 6-7"/></svg><strong>Cek booking</strong><small>Periksa status pesanan</small></a>
  </nav>
</section>
<div class="wrap home-content f7-content">
  <div class="f7-date-wrap">
    <?php require APP_ROOT . '/resources/views/components/date-form.php'; ?>
  </div>
  <?php if (!empty($navUser) && ($navUser['role'] ?? '') === 'user'): ?>
    <div class="member-greeting"><strong>Selamat datang kembali, <?= e($navUser['name']) ?>.</strong> <a class="f7-action-btn f7-action-btn--soft" href="<?= e(url('riwayat-sewa')) ?>">Lihat riwayat sewa</a></div>
  <?php endif; ?>

  <section class="f7-section f7-gear-section" aria-labelledby="gear-title" data-rail>
    <div class="f7-section-heading">
      <div><p class="f7-kicker">KATALOG PERLENGKAPAN</p><h2 id="gear-title">Perlengkapan untuk langkah berikutnya.</h2><p class="muted">Pilihan paket dan alat utama dari katalog. Stok dicek setelah kamu memilih tanggal.</p></div>
      <div class="f7-rail-head">
      <div class="f7-rail-controls" hidden>
        <button type="button" class="f7-rail-btn" data-rail-prev aria-controls="f7-rail-track" aria-label="Geser ke perlengkapan sebelumnya"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m6-6-6 6 6 6"/></svg></button>
        <button type="button" class="f7-rail-btn" data-rail-next aria-controls="f7-rail-track" aria-label="Geser ke perlengkapan berikutnya"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
      </div>
      <a class="f7-catalog-cta f7-action-btn f7-action-btn--soft" href="<?= e(url('katalog')) ?>">Lihat semua perlengkapan <svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
      </div>
    </div>
    <?php if ($dbError): ?>
      <div class="notice" role="alert"><strong>Katalog belum dapat dimuat.</strong><p>Periksa koneksi server database, lalu <a href="<?= e(url()) ?>">muat ulang Beranda</a>.</p></div>
    <?php elseif (!$homeProducts): ?>
      <div class="f7-empty-catalog"><img src="assets/images/gear-illustration-placeholder.svg" width="640" height="420" alt="" loading="lazy"><div><h3>Perlengkapan belum terdaftar</h3><p class="muted">Foto, harga, dan stok akan tampil setelah produk asli ditambahkan ke katalog. Kamu tetap bisa membaca panduan sewa.</p><a class="f7-action-btn f7-action-btn--outline" href="<?= e(url('aturan-sewa')) ?>">Baca cara sewa <span aria-hidden="true">→</span></a></div></div>
    <?php else: ?>
      <?php if ($homeCategories): ?><div class="f7-categories" aria-label="Kategori perlengkapan"><?php foreach (array_slice($homeCategories,0,6) as $category): ?><a href="<?= e(url('katalog',['category'=>(int)$category['id']])) ?>"><?= e($category['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
      <div class="f7-rail" id="f7-rail-track" data-rail-track tabindex="0" role="region" aria-label="Pilihan perlengkapan, geser untuk melihat lainnya">
        <?php $homePackageInfo = is_array($packageInfo ?? null) ? $packageInfo : []; ?>
        <?php foreach (array_slice($homeProducts,0,8) as $product): ?>
          <?php
            $homeVisual = \App\Services\CatalogDisplay::picture($product, $media ?? []);
            $pkgCard = \App\Services\CatalogDisplay::packageCard($product, $homePackageInfo, $media ?? []);
            $homeUrl = url('produk',['id'=>(int)$product['id']]);
          ?>
          <article class="f7-product<?= $pkgCard ? ' is-package' : '' ?>">
            <a class="f7-product-image" href="<?= e($homeUrl) ?>" tabindex="-1" aria-hidden="true">
              <?php if ($pkgCard && $pkgCard['photos']): ?>
                <?php require APP_ROOT . '/resources/views/_partials/package-art.php'; ?>
              <?php else: ?>
                <img src="<?= e($homeVisual['src']) ?>" alt="" width="800" height="600" loading="lazy" decoding="async">
                <?php if ($homeVisual['illustration']): ?><span>Ilustrasi, bukan foto barang</span><?php elseif (\App\Services\CatalogDisplay::photoLabels()['card'] !== ''): ?><span><?= e(\App\Services\CatalogDisplay::photoLabels()['card']) ?></span><?php endif; ?>
              <?php endif; ?>
            </a>
            <div class="f7-product-details">
              <span class="f7-item-kind"><?= $pkgCard ? 'Paket camping' : (($product['product_type'] ?? '') === 'package' ? 'Paket camping' : 'Perlengkapan camping') ?></span>
              <h3><a href="<?= e($homeUrl) ?>"><?= e($product['name']) ?></a></h3>
              <?php if ($pkgCard): ?>
                <p class="pkg-contents"><?= e($pkgCard['contents']) ?></p>
                <?php if ($pkgCard['savings'] > 0): ?><p class="pkg-save">Hemat <strong><?= e(rupiah($pkgCard['savings'])) ?></strong>/hari <span>dibanding sewa satuan</span></p><?php endif; ?>
              <?php endif; ?>
              <div class="f7-product-bottom"><strong><?= e(rupiah((int)$product['daily_price'])) ?> <small>/ hari</small></strong><a class="f7-product-action f7-action-btn f7-action-btn--outline" href="<?= e($homeUrl) ?>">Lihat detail <span aria-hidden="true">→</span></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <p class="f7-stock-help">Ketersediaan unit diperiksa setelah kamu memilih tanggal mulai dan tanggal selesai.</p>
    <?php endif; ?>
  </section>

  <section class="f7-section f7-package" aria-labelledby="package-title">
    <div><p class="f7-kicker">PAKET CAMPING</p><h2 id="package-title">Lebih praktis dengan paket sewa.</h2><p>Setiap booking hanya untuk satu jenis alat atau satu paket, dengan jumlah sesuai ketersediaan.</p><a class="primary f7-action-btn f7-action-btn--solid" href="<?= e(url('katalog',['kind'=>'package'])) ?>">Lihat paket camping <span aria-hidden="true">→</span></a></div>
    <div class="f7-package-note" aria-label="Informasi pemesanan"><span>CATATAN SEWA</span><strong>Pilih tanggal sebelum memesan.</strong><p>Stok dihitung untuk seluruh rentang sewa, termasuk hari mulai dan selesai.</p></div>
  </section>

  <section class="f7-section" aria-labelledby="steps-title">
    <div class="f7-section-heading"><div><p class="f7-kicker">CARA SEWA</p><h2 id="steps-title">Empat langkah, satu perjalanan.</h2></div><a class="f7-action-btn f7-action-btn--soft" href="<?= e(url('aturan-sewa')) ?>">Baca aturan sewa <span aria-hidden="true">→</span></a></div>
    <ol class="f7-steps">
      <li><span>01</span><h3>Pilih tanggal</h3><p>Tentukan hari mulai dan selesai sewa.</p></li>
      <li><span>02</span><h3>Cek alat atau paket</h3><p>Lihat ketersediaan dan pilih jumlah unit.</p></li>
      <li><span>03</span><h3>Reservasi</h3><p>Isi kontak dan lanjutkan pembayaran simulasi sebelum tenggat 30 menit.</p></li>
      <li><span>04</span><h3>Ambil dan kembalikan</h3><p>Ikuti jadwal sewa dan ketentuan operasional.</p></li>
    </ol>
  </section>

  <section class="f7-section f7-article-teaser" aria-labelledby="guide-title">
    <div><p class="f7-kicker">PANDUAN PENDAKIAN</p><h2 id="guide-title">Bekal pengetahuan sebelum berangkat.</h2><p class="muted">Mulai dari memilih tenda, menyiapkan perlengkapan, hingga menjaga kondisi alat setelah digunakan.</p></div>
    <a class="f7-action-btn f7-action-btn--outline" href="<?= e(url('artikel')) ?>">Baca artikel dan panduan <span aria-hidden="true">→</span></a>
  </section>

  <section class="f7-section f7-contact" id="kontak" aria-labelledby="contact-title">
    <div class="f7-section-heading"><div><p class="f7-kicker">KONTAK</p><h2 id="contact-title">Tanya dulu sebelum berangkat.</h2><p class="muted">Hubungi kami untuk menanyakan kondisi alat, jadwal pengambilan, atau paket yang cocok.</p></div></div>
    <?php $contactVariant = 'home'; require APP_ROOT . '/resources/views/components/contact.php'; ?>
  </section>
</div>
