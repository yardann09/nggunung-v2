<?php
$today = new DateTimeImmutable('today');
$maxStart = $today->modify('+365 days')->format('Y-m-d');
$context = array_filter(['start' => $start, 'end' => $end], static fn($v) => $v !== '') + $filterContext;
$isPackage = ($product['product_type'] ?? '') === 'package';
$mediaRows = is_array($media ?? null) ? $media : [];
$gallery = $mediaRows[(int)$product['id']] ?? [];
$picture = \App\Services\CatalogDisplay::picture($product, $mediaRows);
$hasPhotos = count($gallery) > 0;
$stockKnown = $dates !== null && !$error;
$hasValidQuote = $canRent && $total !== null;
?>
<div class="wrap page-content f7p-page f7d-page">
  <nav class="f7p-breadcrumb f7d-breadcrumb" aria-label="Jejak navigasi">
    <a href="<?= e(url()) ?>">Beranda</a><span aria-hidden="true">/</span>
    <a href="<?= e(url('katalog', $context)) ?>">Sewa perlengkapan</a><span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($product['name']) ?></span>
  </nav>

  <?php if ($isPackage): ?>
    <header class="f7d-package-intro" aria-label="Ringkasan paket camping">
      <img src="assets/images/mountain-scenery-camping.webp" alt="" width="1280" height="510" decoding="async">
      <div class="f7d-package-intro-copy">
        <p class="f7d-eyebrow f7d-eyebrow-light">PILIHAN PAKET CAMPING</p>
        <p>Lihat isi paket yang terdaftar, lalu tentukan tanggal dan jumlah sewanya.</p>
      </div>
    </header>
  <?php endif; ?>

  <div class="f7d-grid">
    <div class="f7d-gallery-column">
      <section class="f7d-image-block" aria-label="Gambar perlengkapan">
        <div class="f7d-image-frame">
          <img id="f7p-featured-image" src="<?= e($picture['src']) ?>" alt="<?= e($picture['alt']) ?>" width="800" height="600" decoding="async" fetchpriority="high">
          <span class="f7d-image-flag"><?= e($picture['illustration'] ? 'Ilustrasi jenis alat' : \App\Services\CatalogDisplay::photoLabels()['flag']) ?></span>
          <?php if ($hasPhotos): ?>
            <button class="f7d-enlarge" type="button" data-f7d-open-image aria-haspopup="dialog">Perbesar foto</button>
          <?php endif; ?>
        </div>
        <?php if ($hasPhotos && count($gallery) > 1): ?>
          <div class="f7p-thumbs f7d-photo-options" role="group" aria-label="Pilih foto perlengkapan">
            <?php foreach ($gallery as $i => $photo): ?>
              <button class="f7p-thumb f7d-photo-option<?= $i === 0 ? ' is-active' : '' ?>" type="button"
                data-gallery-src="<?= e($photo['path']) ?>" data-gallery-alt="<?= e($photo['alt'] ?: $product['name']) ?>"
                aria-label="Tampilkan foto <?= e($i + 1) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                <img src="<?= e($photo['path']) ?>" alt="" width="120" height="90" loading="lazy" decoding="async">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <p class="f7d-photo-caption">
          <?= $hasPhotos
            ? e(\App\Services\CatalogDisplay::photoLabels()['caption'])
            : 'Foto barang belum tersedia. Gambar ini hanya ilustrasi kategori, bukan representasi kondisi unit.' ?>
        </p>
        <?php $photoCredit = $hasPhotos ? \App\Services\CatalogDisplay::photoCredit((string) $gallery[0]['path']) : null; ?>
        <?php if ($photoCredit): ?>
          <p class="f7d-photo-credit">
            Foto: <a href="<?= e($photoCredit['author_url'] ?? $photoCredit['source_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"><?= e($photoCredit['author']) ?></a>
            / <a href="<?= e($photoCredit['source_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"><?= e($photoCredit['source'] ?? 'Sumber') ?></a>,
            lisensi <a href="<?= e($photoCredit['license_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"><?= e($photoCredit['license']) ?></a><?= !empty($photoCredit['changes']) ? ', ' . e($photoCredit['changes']) : '' ?>.
          </p>
        <?php endif; ?>
      </section>

      <?php if ($isPackage): ?>
        <section class="f7d-package-parts" aria-labelledby="f7d-parts-title">
          <div class="f7d-section-heading">
            <span class="f7d-eyebrow">KOMPONEN TERDAFTAR</span>
            <h2 id="f7d-parts-title">Apa saja isi paket ini?</h2>
            <p>Daftar berikut mengikuti data komponen paket yang tersimpan dalam sistem.</p>
          </div>
          <?php if ($packageContents): ?>
            <ul class="f7d-part-list">
              <?php foreach ($packageContents as $part): ?>
                <li><span class="f7d-part-name"><?= e($part['name']) ?></span><strong><?= e($part['units_per_package']) ?> unit / paket</strong></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <div class="f7d-honest-empty">Komponen paket belum dicatat. Periksa detail dengan petugas sebelum memesan.</div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </div>

    <div class="f7d-purchase-column">
      <div class="f7d-product-heading">
        <p class="f7d-eyebrow"><?= $isPackage ? 'PAKET CAMPING' : 'PERLENGKAPAN CAMPING' ?></p>
        <h1><?= e($product['name']) ?></h1>
        <p class="f7d-heading-description"><?= nl2br(e($product['description'] ?: 'Deskripsi perlengkapan belum tersedia.')) ?></p>
        <div class="f7d-price-line"><strong><?= e(rupiah((int)$product['daily_price'])) ?></strong><span>/ hari sewa</span></div>
        <p class="f7d-price-footnote">Durasi dihitung inklusif. Satu booking berisi satu alat atau satu paket.</p>
      </div>

      <section class="f7d-reservation" aria-labelledby="f7d-reservation-title">
        <div class="f7d-reservation-head">
          <span class="f7d-eyebrow">RENCANA SEWAMU</span>
          <h2 id="f7d-reservation-title">Pilih tanggal dan jumlah</h2>
          <p>Periksa ketersediaan sebelum melanjutkan ke checkout.</p>
        </div>
        <?php if ($error): ?>
          <div class="f7d-alert f7d-alert-error" role="alert"><strong>Periksa pilihan sewa</strong><p><?= e($error) ?></p></div>
        <?php endif; ?>
        <form class="detail-search f7p-form f7d-form" method="get" action="index.php" data-f7p-form aria-label="Periksa tanggal dan stok">
          <input type="hidden" name="r" value="produk"><input type="hidden" name="id" value="<?= e($product['id']) ?>">
          <?php foreach ($filterContext as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
          <div class="f7d-date-grid">
            <div><label for="detail-start">Tanggal mulai</label><input type="date" id="detail-start" name="start" min="<?= e($today->format('Y-m-d')) ?>" max="<?= e($maxStart) ?>" value="<?= e($start) ?>" required></div>
            <div><label for="detail-end">Tanggal selesai</label><input type="date" id="detail-end" name="end" min="<?= e($today->format('Y-m-d')) ?>" value="<?= e($end) ?>" required></div>
          </div>
          <div class="f7d-quantity-row">
            <div><label for="detail-qty">Jumlah <?= $isPackage ? 'paket' : 'unit' ?></label><span>1 sampai 10, mengikuti stok nyata</span></div>
            <input type="number" id="detail-qty" name="qty" min="1" max="10" step="1" value="<?= e($qty) ?>" required>
          </div>
          <button type="submit" class="f7c-btn f7c-btn--outline f7d-verify">Periksa stok dan estimasi</button>
        </form>

        <div class="f7d-quote" aria-live="polite">
          <h3>Ringkasan sementara</h3>
          <?php if ($stockKnown): ?>
            <dl class="f7d-quote-lines">
              <div><dt>Durasi sewa</dt><dd><?= e($dates['days']) ?> hari, inklusif</dd></div>
              <div><dt>Jumlah</dt><dd><?= e($qty) ?> <?= $isPackage ? 'paket' : 'unit' ?></dd></div>
              <div><dt>Stok pada periode ini</dt><dd><?= e($stock) ?> <?= $isPackage ? 'paket' : 'unit' ?></dd></div>
              <?php if ($total !== null): ?><div class="f7d-quote-total"><dt>Estimasi biaya</dt><dd><?= e(rupiah($total)) ?></dd></div><?php endif; ?>
            </dl>
            <?php if ($hasValidQuote): ?>
              <div class="f7d-stock-status f7d-stock-ok"><span aria-hidden="true">✓</span> Jumlah yang dipilih tersedia saat diperiksa.</div>
            <?php else: ?>
              <div class="f7d-stock-status f7d-stock-low">Stok belum mencukupi. Ubah jumlah atau tanggal sewa.</div>
            <?php endif; ?>
          <?php else: ?>
            <p class="f7d-unchecked">Belum ada ketersediaan yang diverifikasi. Pilih kedua tanggal, lalu tekan Periksa stok dan estimasi.</p>
          <?php endif; ?>
          <p class="f7d-outdated" data-f7d-outdated hidden role="status">Pilihan tanggal atau jumlah berubah. Periksa kembali stok dan estimasi sebelum checkout.</p>
        </div>

        <?php if ($hasValidQuote): ?>
          <a class="f7c-btn f7c-btn--primary f7d-checkout" data-f7d-checkout
            href="<?= e(url('checkout', ['product_id'=>(int)$product['id'], 'start'=>$start, 'end'=>$end, 'qty'=>$qty])) ?>">Lanjut ke checkout <span aria-hidden="true">→</span></a>
        <?php else: ?>
          <button class="f7c-btn f7c-btn--primary f7d-checkout" type="button" disabled>Checkout tersedia setelah stok valid</button>
        <?php endif; ?>
        <p class="f7d-server-note">Stok akan dihitung ulang pada checkout. Pemeriksaan ini belum menahan unit.</p>
      </section>

      <aside class="f7d-policy-note" aria-label="Ringkasan aturan penyewaan">
        <h2>Ketentuan penting</h2>
        <ul>
          <li>Sewa maksimal 30 hari, termasuk tanggal mulai dan selesai.</li>
          <li>Jam layanan 08.00 sampai 17.00 WIB.</li>
          <li>Pengembalian sampai 18.00 WIB memerlukan janji khusus.</li>
          <li>Booking pending dengan pembayaran belum selesai berlaku maksimal 30 menit.</li>
        </ul>
        <a class="f7c-btn f7c-btn--soft f7d-rules-link" href="<?= e(url('aturan-sewa')) ?>">Baca aturan sewa lengkap <span aria-hidden="true">→</span></a>
      </aside>
    </div>
  </div>

  <?php if ($isPackage): ?>
    <section class="f7d-extra" aria-labelledby="f7d-extra-title">
      <div>
        <p class="f7d-eyebrow">INFORMASI PAKET</p>
        <h2 id="f7d-extra-title">Paket sesuai kebutuhan perjalananmu</h2>
      </div>
      <p>Periksa nama alat dan jumlah komponen terdaftar di atas. Ketersediaan paket mengikuti stok yang dihitung sistem untuk tanggal yang kamu pilih.</p>
    </section>
  <?php endif; ?>
</div>
<?php if ($hasPhotos): ?>
  <dialog class="f7d-image-dialog" id="f7d-image-dialog" aria-label="Foto perlengkapan ukuran besar">
    <div class="f7d-dialog-controls"><button type="button" class="f7c-btn f7c-btn--outline" data-f7d-close-image>Tutup foto</button></div>
    <img src="<?= e($picture['src']) ?>" alt="<?= e($picture['alt'] ?: $product['name']) ?>" width="1200" height="900" data-f7d-large-image>
  </dialog>
<?php endif; ?>
