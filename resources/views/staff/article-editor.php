<?php $article=$article??[]; $editing=!empty($article['id']); ?>
<div class="wrap page-content phase5c reading-wide">
  <a class="f7w-back-button" href="<?= e(url('artikel-kelola')) ?>">← Kembali ke daftar artikel</a>
  <div class="p5c-title"><div><span class="eyebrow">KONTEN / EDITOR</span><h1><?= $editing?'Ubah artikel':'Tambah artikel' ?></h1><p class="muted">Tulis sebagai teks biasa; paragraf dipisahkan dengan baris kosong. HTML tidak dieksekusi di halaman publik.</p></div></div>
  <?php if($errors): ?><div class="p5c-error" role="alert"><strong>Periksa isian:</strong><?php foreach($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
  <?php if(($article['status']??'')==='archived'): ?><div class="p5c-notice" role="status">Artikel berada di arsip. Menyimpan dengan status Draf atau Terbit akan mengaktifkan kembali artikel.</div><?php endif; ?>
  <form method="post" action="<?= e(url('artikel-simpan')) ?>" class="p5c-form">
    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
    <input type="hidden" name="id" value="<?= $editing?(int)$article['id']:'' ?>">
    <label for="p5c-title">Judul artikel *</label><input id="p5c-title" type="text" name="title" required minlength="5" maxlength="200" value="<?= e($article['title']??'') ?>" autocomplete="off">
    <label for="p5c-slug">Slug URL *</label><input id="p5c-slug" type="text" name="slug" required maxlength="180" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?= e($article['slug']??'') ?>" autocomplete="off" aria-describedby="p5c-slug-help"><p class="p5c-help" id="p5c-slug-help">Contoh: tips-tenda-pemula. Harus unik; perubahan slug mengubah alamat artikel.</p>
    <label for="p5c-excerpt">Ringkasan (opsional)</label><textarea id="p5c-excerpt" name="excerpt" rows="3" maxlength="500"><?= e($article['excerpt']??'') ?></textarea>
    <label for="p5c-body">Isi artikel *</label><textarea id="p5c-body" name="body" rows="14" required minlength="50" maxlength="30000"><?= e($article['body']??'') ?></textarea>
    <label for="p5c-status">Status</label><select id="p5c-status" name="status"><option value="draft" <?= ($article['status']??'draft')!=='published'?'selected':'' ?>>Draf — tidak tampil di publik</option><option value="published" <?= ($article['status']??'')==='published'?'selected':'' ?>>Terbit — tampil di publik</option></select>
    <p class="p5c-help">Konten baru akan tampil di publik setelah status Terbit disimpan.</p>
    <div class="p5c-form-actions"><button class="primary" type="submit">Simpan artikel</button><a class="outline" href="<?= e(url('artikel-kelola')) ?>">Batal</a></div>
  </form>
</div>
