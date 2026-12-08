<?php
declare(strict_types=1);

/**
 * Menyiapkan 3 akun demo wajib UAS (format dari dosen):
 *   Admin : admin@demo.test / Admin#2026
 *   Staff : staff@demo.test / Staff#2026
 *   User  : user@demo.test  / User#2026
 *
 * Kata sandi demo ini lebih pendek dari aturan form Admin (minimal 12 karakter), jadi akun
 * tidak bisa dibuat lewat UI. Skrip ini menulis langsung dengan password_hash() bawaan PHP.
 * Aman dijalankan berulang: akun yang sudah ada diperbarui (peran, status aktif, kata sandi).
 *
 * Pemakaian (dari folder proyek):
 *   C:\xampp\php\php.exe tools\set-demo-accounts.php --check
 *   C:\xampp\php\php.exe tools\set-demo-accounts.php --apply
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$accounts = [
    ['name' => 'Admin Demo', 'email' => 'admin@demo.test', 'password' => 'Admin#2026', 'role' => 'admin'],
    ['name' => 'Staff Demo', 'email' => 'staff@demo.test', 'password' => 'Staff#2026', 'role' => 'staff'],
    ['name' => 'User Demo',  'email' => 'user@demo.test',  'password' => 'User#2026',  'role' => 'user'],
];

$mode = $argv[1] ?? '';
if (!in_array($mode, ['--check', '--apply'], true)) {
    fwrite(STDERR, "Pakai --check (lihat saja) atau --apply (tulis ke database).\n");
    exit(2);
}
$apply = $mode === '--apply';

try {
    $db = Database::connection();
    $schema = (string)$db->query('SELECT DATABASE()')->fetchColumn();
    if (!Database::isAllowedName($schema)) {
        throw new RuntimeException('DB guard: hanya database V2 yang diizinkan; terdeteksi ' . $schema);
    }
    echo "Database: {$schema}\nMode    : " . ($apply ? 'APPLY' : 'CHECK (baca saja)') . "\n\n";

    if ($apply) {
        $db->beginTransaction();
    }
    foreach ($accounts as $a) {
        $q = $db->prepare('SELECT id,name,role,is_active,password_hash FROM users WHERE email=? LIMIT 1');
        $q->execute([$a['email']]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo "- {$a['email']}: belum ada, akan DIBUAT sebagai {$a['role']}\n";
            if ($apply) {
                $ins = $db->prepare('INSERT INTO users (name,email,phone,password_hash,role,is_active) VALUES (?,?,NULL,?,?,1)');
                $ins->execute([$a['name'], $a['email'], password_hash($a['password'], PASSWORD_DEFAULT), $a['role']]);
            }
            continue;
        }
        $same = $row['role'] === $a['role'] && (int)$row['is_active'] === 1 && password_verify($a['password'], (string)$row['password_hash']);
        if ($same) {
            echo "- {$a['email']}: sudah sesuai ({$a['role']}, aktif, kata sandi cocok)\n";
            continue;
        }
        echo "- {$a['email']}: ada (#{$row['id']}), akan DISESUAIKAN menjadi {$a['role']}, aktif, kata sandi demo\n";
        if ($apply) {
            $up = $db->prepare('UPDATE users SET role=?, is_active=1, password_hash=? WHERE id=?');
            $up->execute([$a['role'], password_hash($a['password'], PASSWORD_DEFAULT), (int)$row['id']]);
        }
    }
    if ($apply) {
        $db->commit();
        echo "\nSelesai. Coba login dengan ketiga akun di atas.\n";
    } else {
        echo "\nBelum ada perubahan. Jalankan dengan --apply untuk menulis.\n";
    }
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
