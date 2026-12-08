<div class="wrap page-content reading article-reader f7p-editorial">
  <a class="f7p-back-button" href="<?= e(url('artikel')) ?>"><span aria-hidden="true">←</span> Semua panduan</a>
  <p class="eyebrow">PANDUAN PERJALANAN</p>
  <h1><?= e($article['title']) ?></h1>
  <?php if (!empty($article['excerpt'])): ?><p class="muted article-lead"><?= e($article['excerpt']) ?></p><?php endif; ?>
  <div class="article-body"><?php
    // Artikel disimpan sebagai teks biasa. Tidak memproses HTML dari database.
    foreach (preg_split('/\R\s*\R/u', trim((string)$article['body'])) as $paragraph):
      if (trim($paragraph) === '') { continue; }
  ?><p><?= nl2br(e(trim($paragraph))) ?></p><?php endforeach; ?></div>
  <a class="outline" href="<?= e(url('katalog')) ?>">Jelajahi perlengkapan</a>
</div>
