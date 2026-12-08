<!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Beranda') ?> | Nggunung.id</title>
<?php
$f7UserPages = ['checkout','booking-receipt','receipt','account','booking-history','booking-lookup','booking-status','pickup-card','cancellation-history','cancellation-form','p5b-user-history','p5b-user-form'];
$f7Workspace = in_array($group ?? 'public', ['staff', 'admin'], true);
?>
<script src="assets/js/theme-init.js"></script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Lora:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="assets/css/app.css?v=auth16">
<link rel="stylesheet" href="assets/css/phase3a-public.css">
<link rel="stylesheet" href="assets/css/phase3b-inventory.css">
<link rel="stylesheet" href="assets/css/workspace-nav.css?v=1">
<link rel="stylesheet" href="assets/css/account-menu.css?v=1">
<script defer src="assets/js/app.js"></script>
<script defer src="assets/js/account-menu.js?v=7b5h1"></script>
<script defer src="assets/js/phase3b-inventory.js"></script>
<link rel="stylesheet" href="assets/css/operations-dashboard.css?v=2">
<link rel="stylesheet" href="assets/css/phase4a-checkout.css?v=1">
<script defer src="assets/js/phase4a-checkout.js?v=1"></script>
<script defer src="assets/js/phase4c-booking.js?v=1"></script>
<link rel="stylesheet" href="assets/css/phase4b-payment.css?v=1">
<link rel="stylesheet" href="assets/css/phase4c-booking.css?v=1">
<link rel="stylesheet" href="assets/css/phase5a-operations.css?v=1">
<link rel="stylesheet" href="assets/css/phase5b-cancellation.css?v=1">
<script defer src="assets/js/phase5b-cancellation.js?v=1"></script>
<link rel="stylesheet" href="assets/css/phase5c-articles.css?v=1">
<link rel="stylesheet" href="assets/css/phase5c23.css?v=1">
<?php if (($page ?? '') === 'home'): ?>
<link rel="stylesheet" href="assets/css/phase7b-mountain-home.css?v=7b33">
<script defer src="assets/js/hero-parallax.js?v=1"></script>
<script defer src="assets/js/home-rail.js?v=1"></script>
<?php endif; ?>
<?php if (in_array(($page ?? ''), ['catalog','product-detail'], true)): ?>
<link rel="stylesheet" href="assets/css/phase7b4-catalog.css?v=7b4-1">
<?php if (($page ?? '') === 'catalog'): ?><link rel="stylesheet" href="assets/css/phase7b41-catalog.css?v=7b41-1"><?php endif; ?>
<script defer src="assets/js/phase7b4-catalog.js?v=7b4-1"></script>
<?php if (($page ?? '') === 'product-detail'): ?>
<link rel="stylesheet" href="assets/css/phase7b42-detail.css?v=7b42-1">
<script defer src="assets/js/phase7b42-detail.js?v=7b42-1"></script>
<?php endif; ?>
<?php endif; ?>
<?php if (in_array(($page ?? ''), $f7UserPages, true)): ?>
<link rel="stylesheet" href="assets/css/phase7b5-user.css?v=7b5-2">
<script defer src="assets/js/phase7b5-user.js?v=7b5-1"></script>
<?php endif; ?>
<link rel="stylesheet" href="assets/css/phase7b5-header-controls.css?v=7b5h1">
<?php if ($f7Workspace): ?>
<link rel="stylesheet" href="assets/css/phase7b6-workspace.css?v=7b6-4">
<script defer src="assets/js/phase7b6-workspace.js?v=7b6-1"></script>
<?php endif; ?>
<link rel="stylesheet" href="assets/css/phase7b64-context-header.css?v=7b64-1">
<link rel="stylesheet" href="assets/css/phase7b65-public-mobile-nav.css?v=7b65-1">
<link rel="stylesheet" href="assets/css/phase7b66-public-drawer.css?v=7b67-1">
<link rel="stylesheet" href="assets/css/phase7b67-public-pages.css?v=7b67-1">
<link rel="stylesheet" href="assets/css/phase7b611-public-header.css?v=7b611-1">
<?php if (in_array(($page ?? ''), ['login','register'], true)): ?>
<link rel="stylesheet" href="assets/css/phase7b68-auth.css?v=7b68-1">
<link rel="stylesheet" href="assets/css/phase7b69-auth-polish.css?v=7b69-1">
<?php endif; ?>
<link rel="stylesheet" href="assets/css/phase7b612-header-contrast.css?v=7b612-1">
<link rel="stylesheet" href="assets/css/final-uas.css?v=6">
<link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
</head>
<body class="<?= in_array(($page ?? ''), ['catalog','product-detail'], true) ? 'is-' . ($page === 'product-detail' ? 'product' : 'catalog') : (($page ?? '')==='home'?'is-home':(in_array(($page ?? ''),['login','register'],true)?'is-auth':'')) ?><?= in_array(($page ?? ''),$f7UserPages,true) ? ' is-f7u' : '' ?><?= $f7Workspace ? ' is-f7w' : '' ?>">
<?php $navUser = $user ?? \App\Services\Auth::user();
$workspaceRole = is_array($navUser) && in_array(($navUser['role'] ?? ''), ['staff', 'admin'], true) ? $navUser['role'] : null;
$workspacePage = $f7Workspace && $workspaceRole;
$workspaceHome = $workspaceRole === 'admin' ? 'admin-dashboard' : 'staff-dashboard'; ?>
<a class="skip-link" href="#main">Lewati ke isi halaman</a>
<header class="site-header" id="site-header"><div class="wrap flex flex-wrap items-center justify-between gap-3 header-inner">
<a class="wordmark" href="<?= e(url()) ?>" aria-label="Nggunung.id, ke Beranda">
<?php if ($f7Workspace || in_array(($page ?? ''), ['home','catalog','product-detail'], true) || in_array(($page ?? ''), $f7UserPages, true)): ?>
  <svg class="f7-brand-mark" viewBox="0 0 56 42" aria-hidden="true" focusable="false">
    <path d="M4 33 17 18l7 7L33 7l19 26" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="m25 20 8-9 9 13M10 37h36" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity=".7"/>
  </svg>
  <span class="f7-brand-copy"><strong>nggunung.id</strong><small>Sewa Alat Camping, Siap Nanjak.</small></span>
<?php else: ?>nggunung.id<?php endif; ?>
</a>
<?php if (!$workspacePage): ?>
<button type="button" class="f7p-drawer-backdrop" id="public-nav-backdrop" hidden tabindex="-1" aria-label="Tutup navigasi publik"></button>
<nav id="main-nav" aria-label="Navigasi utama" class="flex items-center gap-5">
<div class="f7p-drawer-heading"><span>JELAJAHI NGGUNUNG</span><button type="button" class="f7p-drawer-close" id="public-nav-close" aria-label="Tutup menu navigasi"><span aria-hidden="true">×</span></button></div>
<a href="<?= e(url()) ?>" <?= $page==='home'?'aria-current="page"':'' ?>><svg class="f7p-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Beranda</span></a>
<a href="<?= e(url('katalog',array_filter(['start'=>$start??'','end'=>$end??'']))) ?>" <?= $page==='catalog'&&($kind??'')!=='package'?'aria-current="page"':'' ?>><svg class="f7p-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="3"/><path d="M9 4V2h6v2M9 10h6M12 10v3"/></svg><span>Sewa Perlengkapan</span></a>
<a href="<?= e(url('katalog',array_filter(['start'=>$start??'','end'=>$end??'','kind'=>'package']))) ?>" <?= $page==='catalog'&&($kind??'')==='package'?'aria-current="page"':'' ?>><svg class="f7p-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 9 5-9 5-9-5 9-5ZM3 7v10l9 5 9-5V7M12 12v10"/></svg><span>Paket Camping</span></a>
<a href="<?= e(url('artikel')) ?>" <?= in_array(($page ?? ''),['articles','article'],true)?'aria-current="page"':'' ?>><svg class="f7p-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V6c-3-1-6-1-9 1ZM12 7v14"/></svg><span>Panduan</span></a>
<a href="<?= e(url('cek-booking')) ?>" <?= $page==='booking-lookup'?'aria-current="page"':'' ?>><svg class="f7p-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2m-7 9 3 3 5-6"/></svg><span>Cek Booking</span></a>
<div class="f7p-drawer-preferences" aria-label="Preferensi tampilan">
  <span class="f7p-preferences-heading">TAMPILAN</span>
  <button type="button" id="drawer-theme-toggle" class="f7p-theme-action" aria-label="Aktifkan tema gelap">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 14A8.5 8.5 0 0 1 10 3.5 8.5 8.5 0 1 0 20.5 14Z"/></svg>
    <span class="f7p-theme-current">Tema terang</span><span class="f7p-theme-switch">Ganti tema</span>
  </button>
</div>
<div class="f7p-drawer-footer" aria-hidden="true"><svg viewBox="0 0 56 42" focusable="false"><path d="M4 33 17 18l7 7L33 7l19 26" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M10 37h36" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><div><strong>nggunung.id</strong><small>Sewa Alat Camping, Siap Nanjak.</small></div></div>
</nav>
<?php endif; ?>
<div class="header-actions flex items-center gap-2">
<?php if ($workspaceRole): ?>
<?php if ($workspacePage): ?><a class="f7w-public-cta" href="<?= e(url('katalog')) ?>"><span>Lihat katalog publik</span><span class="f7w-cta-arrow" aria-hidden="true">↗</span></a><?php endif; ?>
<?php if ($workspacePage || ($page ?? '') === 'home'): ?>
<button type="button" class="outline theme-toggle workspace-theme-toggle" id="theme-toggle" title="Ganti tema">Tema gelap</button>
<?php endif; ?>
<details class="workspace-account" id="workspace-account">
  <summary class="workspace-account-trigger" aria-label="Menu akun <?= e($navUser['name']) ?>, <?= $workspaceRole === 'admin' ? 'Admin' : 'Staff' ?>">
    <span class="workspace-avatar" aria-hidden="true"><?= $workspaceRole === 'admin' ? 'A' : 'S' ?></span>
    <span class="workspace-trigger-meta"><strong><?= e($navUser['name']) ?></strong><small><?= $workspaceRole === 'admin' ? 'Admin' : 'Staff' ?></small></span>
    <span class="workspace-arrow" aria-hidden="true">⌄</span>
  </summary>
  <div class="workspace-account-popover">
    <p class="workspace-account-eyebrow">Akun aktif</p>
    <strong class="workspace-account-fullname"><?= e($navUser['name']) ?></strong>
    <span class="workspace-account-email"><?= e($navUser['email'] ?? '') ?></span>
    <span class="workspace-account-role"><?= $workspaceRole === 'admin' ? 'Administrator' : 'Staff' ?></span>
    <hr>
    <a href="<?= e(url($workspaceHome)) ?>">Dashboard <?= $workspaceRole === 'admin' ? 'Admin' : 'Staff' ?></a>
    <form class="workspace-account-logout" method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><button type="submit">Keluar dari akun</button></form>
  </div>
</details>
<?php else: ?>
<?php if ($navUser && ($navUser['role'] ?? '') === 'user'): ?>
<?php if (($page ?? '') === 'home'): ?>
<button type="button" class="outline theme-toggle workspace-theme-toggle" id="theme-toggle" title="Ganti tema">Tema gelap</button>
<?php endif; ?>
<details class="workspace-account" id="f7u-user-account">
  <summary class="workspace-account-trigger" aria-label="Menu akun <?= e($navUser['name']) ?>, Penyewa">
    <span class="workspace-avatar" aria-hidden="true">U</span>
    <span class="workspace-trigger-meta"><strong><?= e($navUser['name']) ?></strong><small>Penyewa</small></span>
    <span class="workspace-arrow" aria-hidden="true">⌄</span>
  </summary>
  <div class="workspace-account-popover">
    <p class="workspace-account-eyebrow">Akun penyewa</p><strong class="workspace-account-fullname"><?= e($navUser['name']) ?></strong>
    <span class="workspace-account-email"><?= e($navUser['email']??'') ?></span><hr>
    <a href="<?= e(url('profil')) ?>">Profil saya</a><a href="<?= e(url('riwayat-sewa')) ?>">Riwayat sewa</a>
    <a href="<?= e(url('pembatalan-saya')) ?>">Status pembatalan</a>
    <form class="workspace-account-logout" method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><button type="submit">Keluar dari akun</button></form>
  </div>
</details>
<?php else: ?>
<?php if (($page ?? '') === 'home'): ?>
<button type="button" class="outline theme-toggle" id="theme-toggle">Tema gelap</button>
<?php endif; ?>
<a class="account-link" href="<?= e(url('login')) ?>">Masuk</a>
<?php endif; ?>
<?php endif; ?>
<?php if (!$f7Workspace): ?><button type="button" hidden id="menu-toggle" class="outline" aria-controls="main-nav" aria-expanded="false" aria-label="Buka menu navigasi">Menu</button><?php endif; ?>
</div>
</div></header>
<?php if ($workspacePage): ?>
<div class="f7w-shell" data-f7w-shell>
<?php require __DIR__ . '/../components/workspace-sidebar.php'; ?>
<button class="f7w-overlay" data-workspace-overlay type="button" hidden aria-label="Tutup menu ruang kerja"></button>
<div class="f7w-column">
  <div class="f7w-mobile-toolbar"><button class="f7w-open" type="button" data-workspace-open aria-controls="f7w-sidebar" aria-expanded="false">☰ <span>Menu ruang kerja</span></button><span><?= $workspaceRole === 'admin' ? 'Area Admin' : 'Area Staff' ?></span></div>
<?php endif; ?>
<main id="main" tabindex="-1"><?php
if ($workspacePage) {
    // Ruang kerja: tombol kembali dipindah ke akhir konten. Navigasi utama sudah ada di sidebar
    // (desktop) dan "Menu ruang kerja" (HP), jadi judul halaman langsung terlihat di atas.
    ob_start();
    require $template;
    $f7Html = (string)ob_get_clean();
    if (preg_match('~<a class="f7w-back-button"[^>]*>.*?</a>~s', $f7Html, $f7Back)) {
        $f7Pos = strpos($f7Html, $f7Back[0]);
        $f7Html = substr_replace($f7Html, '', $f7Pos, strlen($f7Back[0]));
        $f7End = '<nav class="f7w-page-end" aria-label="Kembali">' . $f7Back[0] . '</nav>';
        $f7Last = strrpos($f7Html, '</div>');
        $f7Html = $f7Last === false ? $f7Html . $f7End : substr_replace($f7Html, $f7End, $f7Last, 0);
    }
    echo $f7Html;
} else {
    require $template;
}
?></main>
<?php if ($workspacePage): ?></div></div><?php endif; ?>
<?php if ($workspacePage): ?>
<footer class="f7w-footer">Nggunung.id V2 <span>Ruang kerja internal · Data operasional berasal dari database</span></footer>
<?php else: ?>
<footer class="site-footer"><div class="wrap footer-grid">
<div><a href="<?= e(url()) ?>" class="wordmark">nggunung.id</a><p>Sewa Alat Camping, Siap Nanjak.</p></div>
<div><h2>Jelajahi</h2><a href="<?= e(url('artikel')) ?>">Panduan camping</a><a href="<?= e(url()) ?>">Beranda</a><a href="<?= e(url('katalog',array_filter(['start'=>$start??'','end'=>$end??'']))) ?>">Sewa perlengkapan</a><a href="<?= e(url('katalog',array_filter(['start'=>$start??'','end'=>$end??'','kind'=>'package']))) ?>">Paket camping</a></div>
<div><h2>Bantuan penyewaan</h2><a href="<?= e(url('aturan-sewa')) ?>">Cara dan aturan sewa</a><a href="<?= e(url('cek-booking')) ?>">Cek booking</a><a href="<?= e(url('aturan-sewa')) ?>#pengembalian">Pengembalian alat</a></div>
<div><h2>Kontak &amp; operasional</h2><p>08.00–17.00 WIB · pengembalian hingga 18.00 WIB dengan janji khusus.</p><?php $contactVariant = 'footer'; require APP_ROOT . '/resources/views/components/contact.php'; ?></div>
</div><div class="wrap footer-base">© <?= date('Y') ?> Nggunung.id <span>Sewa Alat Camping, Siap Nanjak.</span></div></footer>
<?php endif; ?>
</body></html>
