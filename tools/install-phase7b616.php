<?php
declare(strict_types=1);
/** Pemasang terarah: default hanya cek; --apply membuat backup dan menyisipkan hook. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
$mode = $argv[1] ?? '--check';
if (!in_array($mode, ['--check','--apply'], true)) { fwrite(STDERR,"Pakai --check atau --apply\n"); exit(2); }
$root = dirname(__DIR__);
$file = $root.'/public/index.php';
if (!is_file($file)) { fwrite(STDERR,"Tidak ditemukan: public/index.php\n"); exit(1); }
$content = (string)file_get_contents($file);
$marker = '// NGGUNUNG_F7B616_EXPIRY_SWEEP';
if (str_contains($content,$marker)) { echo "ALREADY INSTALLED: tidak ada perubahan.\n"; exit(0); }
$anchor = 'try { $router->dispatch(';
if (substr_count($content,$anchor) !== 1) {
    fwrite(STDERR, "GAGAL: titik penyisipan tidak unik. Tidak mengubah apa pun.\n"); exit(1);
}
$eol = str_contains($content,"\r\n") ? "\r\n" : "\n";
$snippet = <<<'PHP'
// NGGUNUNG_F7B616_EXPIRY_SWEEP — GET katalog/produk/checkout, maks. 50 booking/kunjungan.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && in_array((string)($_GET['r'] ?? 'beranda'), ['katalog', 'produk', 'checkout'], true)) {
    try {
        \App\Models\BookingLifecycle::expireDue(50);
    } catch (\Throwable $e) {
        error_log('F7B616 expiry sweep gagal: '.$e::class.': '.$e->getMessage());
        \App\Core\View::render('error', [
            'title' => 'Stok belum dapat diperiksa',
            'message' => 'Coba kembali saat layanan tersedia.'
        ], 503);
        exit;
    }
}
PHP;
$snippet = str_replace("\n",$eol,$snippet).$eol;
$updated = str_replace($anchor,$snippet.$anchor,$content);
if ($mode === '--check') { echo "CHECK OK: lokasi penyisipan ditemukan; source belum diubah.\n"; exit(0); }
$tmp = $file.'.f7b616.tmp.php';
$backup = $file.'.bak-f7b616-'.date('Ymd-His');
if (file_put_contents($tmp,$updated,LOCK_EX) === false) { fwrite(STDERR,"Gagal menulis temporary file\n"); exit(1); }
$php = PHP_BINARY;
$command = escapeshellarg($php).' -l '.escapeshellarg($tmp).' 2>&1';
exec($command,$output,$code);
if ($code !== 0) { @unlink($tmp); fwrite(STDERR,"PHP syntax FAIL: ".implode("\n",$output)."\n"); exit(1); }
if (!copy($file,$backup)) { @unlink($tmp); fwrite(STDERR,"Backup gagal; pemasangan dibatalkan\n"); exit(1); }
if (!rename($tmp,$file)) { fwrite(STDERR,"Pemasangan gagal. Backup tersedia: {$backup}\n"); exit(1); }
echo "APPLIED: hook expiry terpasang.\nBACKUP: {$backup}\n";
