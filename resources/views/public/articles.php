<div class="wrap page-content reading f7p-editorial f7p-guides">
  <a class="f7p-back-button" href="<?= e(url()) ?>"><span aria-hidden="true">←</span> Kembali ke Beranda</a>
  <header class="f7p-page-intro"><p class="eyebrow">CATATAN PERJALANAN</p><h1>Panduan camping</h1><p class="muted">Persiapan sederhana sebelum menyewa perlengkapan.</p></header>
  <?php if (!$articles): ?>
    <section class="f7p-guides-empty" aria-labelledby="f7p-empty-title">
      <div class="f7p-guides-symbol" aria-hidden="true"><svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M50 22c-11-7-23-9-36-5v57c13-4 25-2 36 5 11-7 23-9 36-5V17c-13-4-25-2-36 5Zm0 0v57"/><path d="m26 35 10-6 8 5M60 34l10-6 8 5"/></svg></div>
      <div><h2 id="f7p-empty-title">Belum ada artikel yang diterbitkan.</h2><p>Artikel akan ditampilkan setelah konten ditinjau dan diterbitkan.</p>
        <a class="primary f7p-guide-cta" href="<?= e(url('katalog')) ?>">Jelajahi Perlengkapan <span aria-hidden="true">→</span></a>
      </div>
    </section>
  <?php else: ?>
    <div class="article-index">
    <?php foreach ($articles as $i=>$article): ?>
      <article class="article-item"><span class="eyebrow"><?= e(str_pad((string)($i+1),2,'0',STR_PAD_LEFT)) ?> / PANDUAN</span>
        <h2><a href="<?= e(url('baca-artikel',['slug'=>$article['slug']])) ?>"><?= e($article['title']) ?></a></h2>
        <p><?= e($article['excerpt'] ?? '') ?></p>
        <a class="f7p-inline-link" href="<?= e(url('baca-artikel',['slug'=>$article['slug']])) ?>">Baca artikel <span aria-hidden="true">→</span></a>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
