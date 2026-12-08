<?php
declare(strict_types=1);

/** Diagnostik BACA-SAJA Fase 4B. Tidak mengubah data MySQL. */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $db = \App\Core\Database::connection();
    $meta = $db->query('SELECT DATABASE() AS db, @@port AS port, @@session.time_zone AS tz, UTC_TIMESTAMP() AS utc_now')->fetch(PDO::FETCH_ASSOC);
    echo 'Database : ' . $meta['db'] . PHP_EOL;
    echo 'Port     : ' . $meta['port'] . PHP_EOL;
    echo 'Zona sesi: ' . $meta['tz'] . PHP_EOL;
    echo 'UTC DB   : ' . $meta['utc_now'] . PHP_EOL;
    if ($meta['db'] !== 'nggunung_v2_clean') {
        throw new RuntimeException('Bukan database V2 yang disetujui.');
    }

    $id = filter_var($argv[1] ?? '1', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id === false) {
        throw new InvalidArgumentException('Masukkan ID booking positif, contoh: 1');
    }

    $q = $db->prepare("SELECT id, booking_code, status, payment_status, payment_expires_at,
        UTC_TIMESTAMP() AS utc_now,
        TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), payment_expires_at) AS detik_menuju_batas,
        CASE WHEN status='pending' AND payment_status='unpaid'
              AND payment_expires_at <= UTC_TIMESTAMP() THEN 1 ELSE 0 END AS kandidat
        FROM bookings WHERE id=?");
    $q->execute([$id]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo "Booking ID {$id} tidak ditemukan." . PHP_EOL;
        exit(0);
    }
    echo 'Kode     : ' . $row['booking_code'] . PHP_EOL;
    echo 'Status   : ' . $row['status'] . '/' . $row['payment_status'] . PHP_EOL;
    echo 'Batas UTC: ' . ($row['payment_expires_at'] ?? 'NULL') . PHP_EOL;
    echo 'Selisih dtk (positif=belum lewat; nol/negatif=lewat): ' . ($row['detik_menuju_batas'] ?? 'NULL') . PHP_EOL;
    echo 'Kandidat expiry booking ini: ' . ((int)$row['kandidat'] === 1 ? 'YA' : 'TIDAK') . PHP_EOL;
    echo 'Kandidat expiry seluruh DB menurut model: ' . \App\Models\BookingLifecycle::countDue() . PHP_EOL;
    echo 'Selesai: baca-saja, tidak ada perubahan data.' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e::class . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
