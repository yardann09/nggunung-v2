<div class="wrap auth-shell">
  <section class="auth-split auth-split--register" aria-labelledby="register-title">
    <aside class="auth-story auth-story--editorial" aria-label="Identitas Nggunung.id">
      <img src="assets/images/mountain-editorial-hero-mobile.webp" class="auth-story-art auth-story-art--photo auth-story-art--hiker" alt="" width="940" height="1195" decoding="async">
      <div class="auth-story-top"><span class="auth-story-brand">nggunung.id</span><span class="auth-story-index">02 / PENDAFTARAN</span></div>
      <div class="auth-story-content">
        <h2>Siapkan perjalananmu<br>selanjutnya.</h2>
        <p>Sewa Alat Camping, Siap Nanjak.</p>
      </div>
    </aside>
    <div class="auth-main">
      <div class="auth-card auth-card--register">
        <p class="auth-context">Pendaftaran penyewa</p>
        <h1 id="register-title">Buat akun penyewa.</h1>
        <p class="auth-description">Daftar untuk menyimpan riwayat sewa. Pendaftaran hanya membuat akun User.</p>
        <?php if (!empty($errors)): ?><div class="notice auth-error-summary" role="alert">Periksa kembali isian yang diberi keterangan.</div><?php endif; ?>
        <form action="<?= e(url('register')) ?>" method="post" class="auth-form" novalidate data-auth-form>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
          <div class="auth-field">
            <label for="name">Nama lengkap</label>
            <input id="name" name="name" value="<?= e($form['name'] ?? '') ?>" autocomplete="name" placeholder="Nama sesuai identitas" required minlength="2" maxlength="120" aria-invalid="<?= isset($errors['name'])?'true':'false' ?>" <?= isset($errors['name'])?'aria-describedby="name-error"':'' ?>>
            <?php if (isset($errors['name'])): ?><span class="field-error" id="name-error"><?= e($errors['name']) ?></span><?php endif; ?>
          </div>
          <div class="auth-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($form['email'] ?? '') ?>" autocomplete="email" placeholder="nama@email.com" required maxlength="191" aria-invalid="<?= isset($errors['email'])?'true':'false' ?>" <?= isset($errors['email'])?'aria-describedby="email-error"':'' ?>>
            <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error"><?= e($errors['email']) ?></span><?php endif; ?>
          </div>
          <div class="auth-field">
            <label for="phone">Nomor telepon <span class="muted small">(opsional)</span></label>
            <input id="phone" name="phone" type="tel" value="<?= e($form['phone'] ?? '') ?>" autocomplete="tel" placeholder="Nomor yang bisa dihubungi" maxlength="25" aria-invalid="<?= isset($errors['phone'])?'true':'false' ?>" <?= isset($errors['phone'])?'aria-describedby="phone-error"':'' ?>>
            <?php if (isset($errors['phone'])): ?><span class="field-error" id="phone-error"><?= e($errors['phone']) ?></span><?php endif; ?>
          </div>
          <div class="auth-field">
            <label for="password">Kata sandi</label>
            <div class="auth-password">
              <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" aria-invalid="<?= isset($errors['password'])?'true':'false' ?>" <?= isset($errors['password'])?'aria-describedby="password-help password-error"':'aria-describedby="password-help"' ?>>
              <button class="auth-password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
            <span class="auth-help" id="password-help">Gunakan 8–72 karakter untuk kata sandi.</span>
            <?php if (isset($errors['password'])): ?><span class="field-error" id="password-error"><?= e($errors['password']) ?></span><?php endif; ?>
          </div>
          <div class="auth-field">
            <label for="password_confirm">Ulangi kata sandi</label>
            <div class="auth-password">
              <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required aria-invalid="<?= isset($errors['password_confirm'])?'true':'false' ?>" <?= isset($errors['password_confirm'])?'aria-describedby="confirm-error"':'' ?>>
              <button class="auth-password-toggle" type="button" data-password-toggle="password_confirm" aria-controls="password_confirm" aria-pressed="false" aria-label="Tampilkan konfirmasi kata sandi">Lihat</button>
            </div>
            <?php if (isset($errors['password_confirm'])): ?><span class="field-error" id="confirm-error"><?= e($errors['password_confirm']) ?></span><?php endif; ?>
          </div>
          <button class="primary auth-submit" type="submit">Buat akun</button>
          <div class="auth-alternative"><span class="auth-alternative-label">Sudah terdaftar?</span><a class="auth-secondary-cta" href="<?= e(url('login')) ?>">Masuk ke akun <span aria-hidden="true">→</span></a></div>
        </form>
      </div>
    </div>
  </section>
</div>
<script defer src="assets/js/auth.js"></script>
