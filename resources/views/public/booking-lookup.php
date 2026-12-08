<div class="wrap page-content f7u f7u-lookup p4c-page p4c-narrow">
  <nav class="f7u-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('beranda')) ?>">Beranda</a><span aria-hidden="true">/</span><span aria-current="page">Cek booking</span></nav>
  <header class="f7u-page-heading"><p class="f7u-kicker">STATUS RESERVASI / VERIFIKASI</p><h1>Cek perjalanan bookingmu.</h1><p class="muted">Masukkan kode booking dan satu kontak yang digunakan saat memesan. Detail hanya tampil jika keduanya cocok.</p></header>
  <div class="f7u-main-grid">
    <section class="f7u-card" aria-labelledby="f7u-lookup-title">
      <div class="f7u-card-head"><h2 id="f7u-lookup-title">Verifikasi reservasi</h2><p class="muted">Tidak memerlukan login, tetapi akses hasil dibatasi selama 10 menit pada sesi verifikasi.</p></div>
      <?php if ($error): ?><div class="f7u-notice f7u-notice--error" role="alert" id="f7u-lookup-error"><?= e($error) ?></div><?php endif; ?>
      <form action="<?= e(url('verifikasi-booking')) ?>" method="post" class="f7u-form" data-p4c-submit>
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <div class="f7u-field"><label for="booking-code">Kode booking</label><input id="booking-code" name="booking_code" maxlength="24" placeholder="NGG-YYYYMMDD-####" autocomplete="off" spellcheck="false" autocapitalize="characters" required value="<?= e($code) ?>"></div>
        <div class="f7u-field"><label for="booking-contact">Email atau nomor telepon</label><input id="booking-contact" name="contact" maxlength="191" autocomplete="off" required aria-describedby="contact-help"><p id="contact-help" class="f7u-helper">Gunakan kontak yang sama dengan reservasi. Kontak tidak ditampilkan di hasil pencarian.</p></div>
        <button class="primary f7u-full-button" type="submit">Periksa status booking</button><span class="p4c-submit-status f7u-helper" aria-live="polite"></span>
      </form>
    </section>
    <aside class="f7u-card f7u-aside-note"><div class="f7u-scenery"><img src="assets/images/mountain-scenery-camping.webp" alt="" loading="lazy" width="1672" height="941"></div><p class="f7u-kicker">MENJAGA PRIVASI</p><h2>Hanya pemilik data yang dapat melihat status.</h2><p>Kode dan kontak diverifikasi bersama. Jumlah percobaan dibatasi untuk mencegah pemeriksaan massal.</p><a class="outline" href="<?= e(url('aturan-sewa')) ?>">Lihat aturan sewa</a></aside>
  </div>
</div>
