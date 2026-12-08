<?php
$isHome = $page==='home';
$today = new DateTimeImmutable('today');
$maxStart = $today->modify('+365 days')->format('Y-m-d');
?>
<section class="date-section <?= $isHome?'':'compact' ?>" id="rencana-sewa" aria-labelledby="date-heading">
<h2 id="date-heading"><?= $isHome?'Kapan kamu berangkat?':'Rencana sewamu' ?></h2>
<p class="muted">Pilih tanggal untuk melihat perlengkapan yang tersedia.</p>
<form class="date-form" method="get" action="index.php" data-date-form>
<input type="hidden" name="r" value="katalog">
<?php foreach (['q','kind','category','sort','stock'] as $field): if (isset($context[$field])): ?><input type="hidden" name="<?= e($field) ?>" value="<?= e($context[$field]) ?>"><?php endif; endforeach; ?>
<div><label for="start">Tanggal mulai</label><input id="start" type="date" name="start" min="<?= e($today->format('Y-m-d')) ?>" max="<?= e($maxStart) ?>" value="<?= e($start??'') ?>" required aria-describedby="date-feedback"></div>
<div><label for="end">Tanggal selesai</label><input id="end" type="date" name="end" min="<?= e($today->format('Y-m-d')) ?>" value="<?= e($end??'') ?>" required aria-describedby="date-feedback"></div>
<button type="submit" class="primary">Cek Ketersediaan</button>
<p id="date-feedback" class="date-feedback" aria-live="polite"><?= e($error??'') ?><?= ($error??'')==='' ? (($dates??null)?e($dates['days'].' hari sewa · '):'').'Harga dihitung per hari, termasuk tanggal mulai dan selesai.' : '' ?></p>
</form>
<p class="muted small">Cek stok tanpa akun. Login diperlukan saat kamu melanjutkan reservasi.</p>
</section>
