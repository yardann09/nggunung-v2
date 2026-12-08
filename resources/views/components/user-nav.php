<?php
/** Shared local navigation. All destination routes are existing guarded routes. */
$activeUserPage = $activeUserPage ?? '';
$menuItems = [
    ['profil', 'Profil', 'profile'],
    ['riwayat-sewa', 'Riwayat sewa', 'history'],
    ['pembatalan-saya', 'Pembatalan', 'cancel'],
    ['cek-booking', 'Cek booking', 'lookup'],
];
?>
<nav class="f7u-user-nav" aria-label="Navigasi akun penyewa">
  <?php foreach ($menuItems as [$route, $label, $key]): ?>
    <a href="<?= e(url($route)) ?>" <?= $activeUserPage === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
