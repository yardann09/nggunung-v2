<?php
$errors = $errors ?? [];
$form = $form ?? ['name' => (string)$user['name'], 'email' => (string)$user['email'], 'phone' => (string)($user['phone'] ?? '')];
$err = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="f7u-field-error" id="err-' . e($key) . '" role="alert">' . e($errors[$key]) . '</p>' : '';
};
$aria = static fn(string $key): string => isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
?>
<div class="wrap page-content f7u f7u-account account-page">
  <header class="f7u-page-heading"><p class="f7u-kicker">AREA PENYEWA / AKUN</p><h1>Ruang perjalananmu.</h1><p class="muted">Kelola data pribadi dan akses cepat ke reservasi yang terhubung dengan akun ini.</p></header>
  <?php $activeUserPage='profile'; require APP_ROOT . '/resources/views/components/user-nav.php'; ?>
  <?php if (!empty($flash)): ?><div class="f7u-notice f7u-notice--success" role="status"><?= e($flash) ?></div><?php endif; ?>
  <?php if (isset($errors['form'])): ?><div class="f7u-notice f7u-notice--error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <div class="f7u-main-grid">
    <div class="f7u-stack">
      <section class="f7u-card" aria-labelledby="f7u-profile-title">
        <div class="f7u-card-head"><p class="f7u-kicker">DATA PRIBADI</p><h2 id="f7u-profile-title">Ubah data pribadi</h2><p class="muted">Data ini dipakai sebagai kontak awal saat checkout. Mengganti email memerlukan kata sandi saat ini.</p></div>
        <form method="post" action="<?= e(url('profil-simpan')) ?>" class="f7u-form" novalidate>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
          <div class="f7u-field"><label for="pf-name">Nama lengkap <span aria-hidden="true">*</span></label><input id="pf-name" name="name" autocomplete="name" minlength="2" maxlength="120" required value="<?= e($form['name']) ?>"<?= $aria('name') ?>><?= $err('name') ?></div>
          <div class="f7u-field"><label for="pf-email">Email <span aria-hidden="true">*</span></label><input id="pf-email" name="email" type="email" autocomplete="email" maxlength="191" required value="<?= e($form['email']) ?>"<?= $aria('email') ?>><?= $err('email') ?></div>
          <div class="f7u-field"><label for="pf-phone">Nomor telepon</label><input id="pf-phone" name="phone" type="tel" autocomplete="tel" maxlength="25" value="<?= e($form['phone']) ?>" placeholder="Contoh: 0812 3456 7890"<?= $aria('phone') ?>><?= $err('phone') ?></div>
          <div class="f7u-field"><label for="pf-current">Kata sandi saat ini <span class="f7u-optional">(wajib bila mengganti email)</span></label><input id="pf-current" name="current_password" type="password" autocomplete="current-password" maxlength="72"<?= $aria('current_password') ?>><?= $err('current_password') ?></div>
          <button class="primary" type="submit">Simpan data pribadi</button>
        </form>
      </section>
      <section class="f7u-card" aria-labelledby="f7u-password-title">
        <div class="f7u-card-head"><p class="f7u-kicker">KEAMANAN</p><h2 id="f7u-password-title">Ganti kata sandi</h2><p class="muted">Gunakan 8–72 karakter. Setelah diganti, sesi login tetap aktif di perangkat ini.</p></div>
        <form method="post" action="<?= e(url('kata-sandi-simpan')) ?>" class="f7u-form" novalidate>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
          <div class="f7u-field"><label for="pw-current">Kata sandi saat ini <span aria-hidden="true">*</span></label><input id="pw-current" name="current_password" type="password" autocomplete="current-password" maxlength="72" required<?= $aria('current_password_pw') ?>><?= $err('current_password_pw') ?></div>
          <div class="f7u-field"><label for="pw-new">Kata sandi baru <span aria-hidden="true">*</span></label><input id="pw-new" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= $aria('new_password') ?>><?= $err('new_password') ?></div>
          <div class="f7u-field"><label for="pw-confirm">Ulangi kata sandi baru <span aria-hidden="true">*</span></label><input id="pw-confirm" name="new_password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= $aria('new_password_confirm') ?>><?= $err('new_password_confirm') ?></div>
          <button class="outline" type="submit">Ganti kata sandi</button>
        </form>
      </section>
    </div>
    <aside class="f7u-card f7u-account-aside" aria-labelledby="f7u-account-next"><div class="f7u-scenery"><img src="assets/images/mountain-scenery-camping.webp" alt="" loading="lazy" width="1672" height="941"></div>
      <p class="f7u-kicker">RINGKASAN AKUN</p><h2 id="f7u-account-next"><?= e((string)$user['name']) ?></h2>
      <dl class="f7u-profile-data">
        <div><dt>Email</dt><dd><?= e((string)$user['email']) ?></dd></div>
        <div><dt>Telepon</dt><dd><?= e((string)($user['phone'] ?: 'Belum diisi')) ?></dd></div>
        <div><dt>Jenis akun</dt><dd>Penyewa</dd></div>
      </dl>
      <div class="f7u-actions f7u-actions--vertical"><a class="primary" href="<?= e(url('riwayat-sewa')) ?>">Lihat riwayat sewa</a><a class="outline" href="<?= e(url('pembatalan-saya')) ?>">Status pembatalan</a><a class="outline" href="<?= e(url('katalog')) ?>">Cari perlengkapan</a></div>
    </aside>
  </div>
</div>
