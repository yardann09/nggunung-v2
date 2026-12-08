<div class="wrap auth-shell">
  <section class="auth-split" aria-labelledby="auth-title">
    <aside class="auth-story auth-story--editorial" aria-label="Identitas Nggunung.id">
      <img src="assets/images/mountain-scenery-camping.webp" class="auth-story-art auth-story-art--photo auth-story-art--tent" alt="" width="1672" height="941" decoding="async">
      <div class="auth-story-top"><span class="auth-story-brand">nggunung.id</span><span class="auth-story-index">01 / AKUN</span></div>
      <div class="auth-story-content">
        <h2>Perjalanan dimulai<br>dari sini.</h2>
        <p>Sewa Alat Camping, Siap Nanjak.</p>
      </div>
    </aside>
    <div class="auth-main">
      <div class="auth-card auth-card--login">
        <a class="auth-back auth-back-button" href="<?= e(url()) ?>"><span aria-hidden="true">←</span> Kembali ke Beranda</a>
        <p class="auth-context">Akun penyewa</p>
        <h1 id="auth-title">Selamat datang.</h1>
        <p class="auth-description">Masuk untuk mengelola akun dan riwayat sewamu. Cek stok tetap bisa dilakukan tanpa login.</p>
        <?php if (!empty($_SESSION['flash'])): ?>
          <div class="success-notice" role="status"><?= e($_SESSION['flash']) ?></div>
          <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form action="<?= e(url('login')) ?>" method="post" class="auth-form" data-auth-form>
          <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
          <input type="hidden" name="next" value="<?= e($next ?? '') ?>">
          <div class="auth-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= e($email ?? '') ?>" autocomplete="username" placeholder="nama@email.com" required maxlength="191">
          </div>
          <div class="auth-field">
            <label for="password">Kata sandi</label>
            <div class="auth-password">
              <input id="password" type="password" name="password" autocomplete="current-password" required>
              <button class="auth-password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
          </div>
          <button class="primary auth-submit" type="submit">Masuk</button>
          <div class="auth-alternative"><span class="auth-alternative-label">Belum punya akun?</span><a class="auth-secondary-cta" href="<?= e(url('register')) ?>">Daftar sebagai penyewa <span aria-hidden="true">→</span></a></div>
        </form>
      </div>
    </div>
  </section>
</div>
<script defer src="assets/js/auth.js"></script>
