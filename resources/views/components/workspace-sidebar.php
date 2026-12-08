<?php
/**
 * Navigasi internal Fase 7B-6. Tidak mengubah izin route/controller.
 * Admin dapat mengakses menu Staff; Staff tidak diberi tautan manajemen akun.
 * Hanya route yang sudah terdaftar di public/index.php.
 * @var string $workspaceRole
 */
$workAdmin = $workspaceRole === 'admin';
$workRoute = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
$workGroups = [
  ['label'=>'Pekerjaan harian', 'items'=>[
    ['title'=>'Ringkasan', 'href'=>$workAdmin?'admin-dashboard':'staff-dashboard', 'routes'=>[$workAdmin?'admin-dashboard':'staff-dashboard'], 'icon'=>'◫'],
    ['title'=>'Booking & serah-terima', 'href'=>'operasional', 'routes'=>['operasional','operasional-detail'], 'icon'=>'▤'],
    ['title'=>'Pembatalan', 'href'=>'pembatalan-antrean', 'routes'=>['pembatalan-antrean','pembatalan-detail'], 'icon'=>'◷'],
    ['title'=>'Perawatan alat', 'href'=>'perawatan-kelola', 'routes'=>['perawatan-kelola'], 'icon'=>'✳'],
  ]],
  ['label'=>'Data & konten', 'items'=>[
    ['title'=>'Inventaris & paket', 'href'=>'inventaris', 'routes'=>['inventaris','inventaris-produk'], 'icon'=>'▦'],
    ['title'=>'Kategori', 'href'=>'kategori', 'routes'=>['kategori','kategori-form'], 'icon'=>'≡'],
    ['title'=>'Artikel', 'href'=>'artikel-kelola', 'routes'=>['artikel-kelola','artikel-form'], 'icon'=>'▣'],
  ]],
];
if ($workAdmin) {
  $workGroups[] = ['label'=>'Pengelolaan', 'items'=>[
    ['title'=>'Tren & laporan', 'href'=>'admin-dashboard', 'fragment'=>'admin-trends', 'routes'=>[], 'icon'=>'↗'],
    ['title'=>'Akun internal', 'href'=>'akun-kelola', 'routes'=>['akun-kelola'], 'icon'=>'♙'],
    ['title'=>'Audit aktivitas', 'href'=>'audit-aktivitas', 'routes'=>['audit-aktivitas'], 'icon'=>'☷'],
    ['title'=>'Area Staff', 'href'=>'staff-dashboard', 'routes'=>['staff-dashboard'], 'icon'=>'↳'],
  ]];
}
?>
<aside class="f7w-sidebar" id="f7w-sidebar" aria-label="Menu ruang kerja <?= $workAdmin ? 'Admin' : 'Staff' ?>">
  <div class="f7w-sidebar-top">
    <p class="f7w-sidebar-kicker">NGGUNUNG / RUANG KERJA</p>
    <div class="f7w-sidebar-name"><span class="f7w-sidebar-symbol" aria-hidden="true">△</span><div><strong><?= $workAdmin?'Manajemen usaha':'Operasional Staff' ?></strong><small><?= $workAdmin?'Ringkasan & pengendalian':'Prioritas kerja harian' ?></small></div></div>
    <button type="button" class="f7w-sidebar-close" data-workspace-close aria-label="Tutup menu ruang kerja">✕</button>
  </div>
  <nav aria-label="Navigasi ruang kerja">
    <?php foreach ($workGroups as $groupLinks): ?>
    <div class="f7w-nav-section"><p class="f7w-nav-label"><?= e($groupLinks['label']) ?></p>
      <?php foreach ($groupLinks['items'] as $link):
        $isActive = in_array($workRoute, $link['routes'], true);
        $href = url($link['href']) . (isset($link['fragment']) ? '#'.$link['fragment'] : '');
      ?>
      <a href="<?= e($href) ?>" class="f7w-nav-link<?= $isActive?' is-active':'' ?>" <?= $isActive?'aria-current="page"':'' ?>><span class="f7w-nav-icon" aria-hidden="true"><?= e($link['icon']) ?></span><span><?= e($link['title']) ?></span><?= $isActive?'<span class="f7w-active-mark" aria-hidden="true"></span>':'' ?></a>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <div class="f7w-nav-section f7w-nav-section--public">
      <p class="f7w-nav-label">Akses publik</p>
      <a href="<?= e(url('katalog')) ?>" class="f7w-nav-link"><span class="f7w-nav-icon" aria-hidden="true">↗</span><span>Lihat katalog publik</span></a>
    </div>
  </nav>
  <div class="f7w-sidebar-bottom"><span class="f7w-hours-dot" aria-hidden="true"></span><div><strong>Jam operasional</strong><small>08.00–17.00 WIB · pengembalian lewat janji hingga 18.00</small></div></div>
</aside>
