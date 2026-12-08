<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

/** Pemeriksaan markup tanpa koneksi database, bukan uji browser maupun otorisasi. */
$root = dirname(__DIR__);
$dashboard = [
    'today' => '2026-11-22',
    'generatedAt' => '22/11/2026 21:00 WIB',
    'startToday' => 0,
    'waitingCancel' => 0,
    'booked30' => 0,
    'paid30' => 0,
    'recent' => [],
    'pending' => [],
    'bookings7' => [],
    'cancellations7' => [],
    'inventoryToday' => [],
];
foreach (range(0, 6) as $day) {
    $dashboard['bookings7'][] = ['date' => '2026-11-' . (string)(16 + $day), 'label' => (string)(16 + $day) . '/11', 'total' => 0];
    $dashboard['cancellations7'][] = ['date' => '2026-11-' . (string)(16 + $day), 'label' => (string)(16 + $day) . '/11', 'total' => 0];
}
$checks = 0;
$render = static function (string $role, ?array $data, bool $error) use ($root): string {
    $dashboard = $data;
    $dashboardError = $error;
    ob_start();
    require $root . '/resources/views/' . $role . '/' . $role . '.php';
    return (string)ob_get_clean();
};
$check = static function (bool $ok, string $name) use (&$checks): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    $checks++;
    echo "PASS: $name\n";
};

$staff = $render('staff', $dashboard, false);
$admin = $render('admin', $dashboard, false);
$check(str_contains($staff, 'Operational') || str_contains($staff, 'Operasional hari ini'), 'Staff fokus pekerjaan harian');
$check(str_contains($staff, 'Antrean kerja') && str_contains($staff, 'Tidak ada pengajuan menunggu'), 'Staff menampilkan booking dan pembatalan');
$check(!str_contains($staff, 'Tren penyewaan') && !str_contains($staff, 'Tingkat pemakaian stok'), 'Staff tidak dibebani laporan Admin');
$check(str_contains($admin, 'Dashboard usaha') && str_contains($admin, 'Tren penyewaan'), 'Admin fokus pengawasan dan tren');
$check(str_contains($admin, 'Tingkat pemakaian stok') && str_contains($admin, 'Buka area Staff'), 'Admin mempunyai alokasi alat dan akses Staff');
$check(!str_contains($staff, 'Buka area Staff'), 'Staff tidak melihat pintasan Admin');
$check(str_contains($staff, 'href="#ops-recent-bookings"') && str_contains($staff, 'id="ops-recent-bookings"'), 'Pintasan Staff menuju anchor valid');
$check(str_contains($admin, 'href="#admin-inventory"') && str_contains($admin, 'id="admin-inventory"'), 'Pintasan Admin menuju anchor valid');
$check(str_contains($staff, 'Belum ada booking') && str_contains($admin, 'Belum ada aktivitas'), 'Empty state jujur tanpa data fiktif');
$check(str_contains($render('staff', null, true), 'Data operasional belum dapat dimuat') && str_contains($render('admin', null, true), 'Laporan belum dapat dimuat'), 'Error state kedua role');
$check(!str_contains($staff, 'href="#"') && !str_contains($admin, 'href="#"'), 'Tidak ada tautan kosong dekoratif');

$filled = $dashboard;
$filled['recent'] = [[
    'booking_code' => 'NGG-TEST', 'product_name' => '<script>BAD</script>', 'quantity' => 1,
    'start_date' => '2026-11-24', 'end_date' => '2026-11-25', 'status' => 'pending',
]];
$filled['pending'] = [['booking_code' => 'NGG-TEST', 'product_name' => 'Carrier', 'requested_at' => '2026-11-22']];
$filled['inventoryToday'] = [['product_name' => 'Carrier', 'total_units' => 2, 'allocated_today' => 1, 'maintenance_units' => 0]];
$filled['bookings7'][0]['total'] = 1;
$check(!str_contains($render('staff', $filled, false), '<script>BAD</script>'), 'Nama produk tetap di-escape pada tabel Staff');
$check(str_contains($render('admin', $filled, false), 'Carrier'), 'Admin menampilkan data inventaris dari input test');
$css = file_get_contents($root . '/public/assets/css/operations-dashboard.css') ?: '';
$check(str_contains($css, '.ops-workspace-layout') && str_contains($css, 'data-theme') === false, 'CSS scoped memakai token tema yang ada');
$check(str_contains($css, '@media(max-width:650px)') && str_contains($css, ':focus-visible'), 'Ada aturan mobile dan fokus keyboard');
echo "$checks/$checks pengujian kontrak redesign PASS.\n";
