<?php
/** @var array<int,array{date:string,label:string,total:int}> $series */
$maxValue = max(1, ...array_column($series, 'total'));
$hasValue = array_sum(array_column($series, 'total')) > 0;
?>
<div class="ops-chart" aria-labelledby="<?= e($chartId) ?>">
  <div class="ops-section-heading"><h2 id="<?= e($chartId) ?>"><?= e($chartTitle) ?></h2><span>WIB · data nyata</span></div>
  <?php if (!$hasValue): ?>
    <p class="ops-chart-empty">Belum ada aktivitas dalam tujuh hari terakhir.</p>
  <?php else: ?>
    <div class="ops-bars" role="img" aria-label="<?= e($chartTitle) ?>: <?= e(implode(', ', array_map(static fn ($d) => $d['label'] . ' sebanyak ' . $d['total'], $series))) ?>">
      <?php foreach ($series as $day): ?>
        <div class="ops-bar-row"><span class="ops-bar-label"><?= e($day['label']) ?></span><div class="ops-bar-track"><?php
          // Lebar memakai kelas (kelipatan 5%), bukan style inline: CSP style-src 'self' memblokir atribut style.
          $pct = (int)$day['total'] > 0 ? max(5, (int)(round(20 * $day['total'] / $maxValue) * 5)) : 0;
        ?><span class="ops-bar-fill ops-w-<?= $pct ?>"></span></div><strong><?= (int)$day['total'] ?></strong></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
