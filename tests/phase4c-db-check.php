<?php
declare(strict_types=1);
/** Read-only integration sanity check, intended for local XAMPP, never prints contacts. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database;
use App\Models\BookingReader;
try {
  $pdo=Database::connection();
  $name=$pdo->query('SELECT DATABASE()')->fetchColumn();
  if ($name!=='nggunung_v2_clean') throw new RuntimeException('Database V2 tidak cocok');
  $stmt=$pdo->query('SELECT user_id FROM bookings GROUP BY user_id ORDER BY user_id LIMIT 1');
  $id=$stmt->fetchColumn();
  if ($id===false) { echo "PASS: database benar; belum ada booking untuk diuji.\n"; exit(0); }
  $history=BookingReader::forUser((int)$id,1,10);
  foreach ($history['rows'] as $row) {
     $owner=$pdo->prepare('SELECT user_id FROM bookings WHERE id=?');
     $owner->execute([(int)$row['id']]);
     if ((int)$owner->fetchColumn()!==(int)$id) throw new RuntimeException('Kebocoran riwayat antar akun');
  }
  echo "PASS: database=$name; pemilik riwayat konsisten; ".count($history['rows'])." booking diperiksa.\n";
  echo "Tabel kontak tidak ditampilkan. Tidak ada data yang diubah.\n";
} catch (Throwable $e) {
  fwrite(STDERR,"FAIL: pembacaan riwayat tidak berhasil. Periksa XAMPP, skema DB, dan log PHP.\n"); exit(1);
}
