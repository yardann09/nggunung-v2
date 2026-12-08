<?php
declare(strict_types=1);

/*
 * Salin file ini menjadi config/database.local.php lalu isi sesuai server.
 * database.local.php tidak masuk Git (lihat .gitignore), jadi password tidak ikut ter-commit.
 *
 * Contoh InfinityFree:
 *   'host' => 'sql123.infinityfree.com', 'database' => 'if0_12345678_nggunung_v2',
 *   'username' => 'if0_12345678', 'password' => '<password akun hosting>'
 * Nama database harus berakhiran nggunung_v2 atau nggunung_v2_clean (dijaga App\Core\Database).
 */
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'nggunung_v2_clean',
    'username' => 'root',
    'password' => '',
];
