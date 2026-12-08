<?php
$stockEnough = (int)$preview['stock'] >= (int)$intent['qty'];
$product = $preview['product'];
$isPackage = ($product['product_type'] ?? '') === 'package';
$unit = $isPackage ? 'paket' : 'unit';
?>
<div class="wrap page-content f7u f7u-checkout checkout-page">
  <nav class="f7u-breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url('katalog')) ?>">Katalog</a><span aria-hidden="true">/</span>
    <a href="<?= e(url('produk',['id'=>$intent['product_id'],'start'=>$intent['start'],'end'=>$intent['end'],'qty'=>$intent['qty']])) ?>">Detail perlengkapan</a><span aria-hidden="true">/</span>
    <span aria-current="page">Checkout</span>
  </nav>
  <header class="f7u-page-heading">
    <p class="f7u-kicker">LANGKAH 02 / 03 · KONFIRMASI SEWA</p>
    <h1>Periksa sebelum berangkat.</h1>
    <p class="muted">Pastikan perlengkapan, periode, dan kontakmu sudah benar. Stok akan diperiksa kembali saat booking dibuat.</p>
  </header>
  <ol class="f7u-steps" aria-label="Tahapan reservasi">
    <li class="is-done"><span aria-hidden="true">01</span> Pilih perlengkapan</li>
    <li class="is-current" aria-current="step"><span aria-hidden="true">02</span> Periksa data sewa</li>
    <li><span aria-hidden="true">03</span> Status booking</li>
  </ol>
  <?php if ($error): ?><div class="f7u-notice f7u-notice--error" role="alert" id="checkout-error"><strong>Booking belum dibuat.</strong><p><?= e($error) ?></p></div><?php endif; ?>
  <div class="f7u-main-grid checkout-layout">
    <section class="f7u-card f7u-contact checkout-form-panel" aria-labelledby="checkout-contact-title">
      <div class="f7u-card-head"><p class="f7u-kicker">DATA PENYEWA</p><h2 id="checkout-contact-title">Siapa yang bertanggung jawab?</h2>
        <p class="muted">Gunakan kontak yang dapat dihubungi saat pengambilan perlengkapan.</p></div>
      <form method="post" action="<?= e(url('checkout-simpan')) ?>" id="checkout-form" data-f7u-submit>
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <div class="f7u-field"><label for="contact-name">Nama lengkap <span aria-hidden="true">*</span></label><input id="contact-name" name="contact_name" autocomplete="name" maxlength="120" minlength="2" required value="<?= e($form['contact_name']) ?>" <?= $error ? 'aria-describedby="checkout-error"' : '' ?>></div>
        <div class="f7u-two-fields">
          <div class="f7u-field"><label for="contact-email">Email</label><input id="contact-email" name="email" type="email" autocomplete="email" maxlength="191" value="<?= e($form['email']) ?>"></div>
          <div class="f7u-field"><label for="contact-phone">Nomor telepon</label><input id="contact-phone" name="phone" type="tel" autocomplete="tel" maxlength="25" value="<?= e($form['phone']) ?>"></div>
        </div>
        <p class="f7u-helper" id="checkout-contact-help">Isi minimal email atau nomor telepon. Perubahan di sini hanya berlaku untuk reservasi ini.</p>
        <?php if (!$stockEnough): ?>
          <div class="f7u-notice f7u-notice--error" role="status"><strong>Stok belum mencukupi.</strong>
            <p>Tersedia <?= e((string)$preview['stock']) ?> <?= e($unit) ?> pada periode ini, sedangkan kamu memilih <?= e((string)$intent['qty']) ?> <?= e($unit) ?>. Ubah tanggal atau jumlah di Detail Produk.</p>
            <a class="outline" href="<?= e(url('produk',['id'=>$intent['product_id'],'start'=>$intent['start'],'end'=>$intent['end'],'qty'=>$intent['qty']])) ?>">Ubah rencana sewa</a>
          </div>
        <?php endif; ?>
        <div class="f7u-confirm-wrap"><p class="f7u-helper">Dengan membuat booking, kamu menyetujui <a href="<?= e(url('aturan-sewa')) ?>">aturan sewa</a>. Belum ada pembayaran uang sungguhan.</p>
          <button class="primary checkout-submit f7u-full-button" type="submit" data-default-label="Buat booking sementara" <?= $stockEnough?'':'disabled' ?>>Buat booking sementara <span aria-hidden="true">→</span></button>
          <p class="f7u-helper" id="checkout-submit-status" aria-live="polite">Booking akan menunggu pembayaran simulasi selama 30 menit.</p>
        </div>
      </form>
    </section>
    <aside class="f7u-card f7u-summary checkout-summary-panel" aria-labelledby="f7u-summary-title">
      <div class="f7u-summary-photo"><img src="assets/images/mountain-scenery-camping.webp" alt="" loading="lazy" width="1672" height="941"></div>
      <p class="f7u-kicker">RINGKASAN RESERVASI</p>
      <h2 id="f7u-summary-title"><?= e($product['name']) ?></h2>
      <p class="f7u-helper">Satu booking untuk satu <?= $isPackage ? 'jenis paket' : 'jenis alat' ?>.</p>
      <dl class="f7u-facts checkout-facts">
        <div><dt>Tanggal mulai</dt><dd><?= e($intent['start']) ?></dd></div>
        <div><dt>Tanggal selesai</dt><dd><?= e($intent['end']) ?></dd></div>
        <div><dt>Durasi</dt><dd><?= e((string)$intent['days']) ?> hari inklusif</dd></div>
        <div><dt>Jumlah</dt><dd><?= e((string)$intent['qty']) ?> <?= e($unit) ?></dd></div>
        <div><dt>Stok saat diperiksa</dt><dd><?= e((string)$preview['stock']) ?> <?= e($unit) ?></dd></div>
        <div><dt>Tarif per hari</dt><dd><?= e(rupiah($product['daily_price'])) ?></dd></div>
      </dl>
      <div class="f7u-total checkout-grand"><span>Estimasi biaya</span><strong><?= e(rupiah($preview['total'])) ?></strong></div>
      <div class="f7u-inline-note"><strong>Perlu diketahui</strong><p>Stok dan harga diperiksa ulang di server. Pengembalian normal sebelum 17.00 WIB pada hari terakhir; pukul 17.00–18.00 memerlukan janji khusus Staff.</p></div>
    </aside>
  </div>
</div>
