<?php
/** @var string $contactVariant 'footer'|'home' */
$c = app_contact();
$items = [];
if ($c['whatsapp']) { $items[] = ['WhatsApp', $c['whatsapp']['label'], $c['whatsapp']['href'], true]; }
if ($c['email']) { $items[] = ['Email', $c['email']['label'], $c['email']['href'], false]; }
if ($c['instagram']) { $items[] = ['Instagram', $c['instagram']['label'], $c['instagram']['href'], true]; }
if ($c['address'] !== '') { $items[] = ['Lokasi', $c['address'], $c['maps'], true]; }
?>
<?php if (($contactVariant ?? 'footer') === 'home'): ?>
<ul class="contact-list" role="list">
  <?php foreach ($items as [$label, $text, $href, $external]): ?>
  <li><span class="contact-label"><?= e($label) ?></span>
    <?php if ($href !== ''): ?><a href="<?= e($href) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($text) ?></a><?php else: ?><span class="contact-value"><?= e($text) ?></span><?php endif; ?></li>
  <?php endforeach; ?>
  <li><span class="contact-label">Jam layanan</span><span class="contact-value">Setiap hari, 08.00–17.00 WIB</span></li>
</ul>
<?php if ($c['is_demo']): ?><p class="contact-demo-note">Kontak demo untuk keperluan proyek; belum terhubung ke layanan pelanggan sungguhan.</p><?php endif; ?>
<?php else: ?>
<?php foreach ($items as [$label, $text, $href, $external]): ?>
<?php if ($href !== ''): ?><a href="<?= e($href) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($label) ?>: <?= e($text) ?></a><?php else: ?><p><?= e($label) ?>: <?= e($text) ?></p><?php endif; ?>
<?php endforeach; ?>
<?php if ($c['is_demo']): ?><p class="footer-note">Kontak demo proyek.</p><?php endif; ?>
<?php endif; ?>
