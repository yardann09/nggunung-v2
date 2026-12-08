<?php
declare(strict_types=1);
/** Validasi ketat skema: sumber V2 tidak akan dieksekusi sebagai database tujuan. */
/** Hapus komentar SQL sebelum pemisahan ';'; jangan jalankan statement di luar allowlist. */
function statements5d(string $sql): array
{
    $clean = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    if (!is_string($clean)) throw new RuntimeException('BOM SQL tidak valid.');
    $clean = preg_replace('~/\*.*?\*/~s', '', $clean);
    if (!is_string($clean)) throw new RuntimeException('Komentar blok SQL tidak valid.');
    $clean = preg_replace('/^[\t ]*(?:--|#)[^\r\n]*(?:\r?\n|$)/m', '', $clean);
    if (!is_string($clean)) throw new RuntimeException('Komentar baris SQL tidak valid.');
    $statements = [];
    foreach (explode(';', $clean) as $raw) {
        if (($statement = trim($raw)) !== '') $statements[] = $statement;
    }
    return $statements;
}
function schema5d(string $file): array
{
    $sql = file_get_contents($file);
    if (!is_string($sql)) throw new RuntimeException('Gagal membaca schema dasar.');
    $allowedSources = ['nggunung_v2_clean','alat_camping_clean'];
    $tables = [
        'users','categories','products','product_images','inventory','package_components',
        'bookings','booking_contacts','booking_allocations','booking_code_sequences',
        'cancellation_requests','booking_events','return_appointments','booking_returns',
        'booking_return_items','maintenance_records','inventory_movements','articles',
    ];
    $seen = [];
    $sourceCreate = null;
    $sourceUse = null;
    $createCount = 0;
    $useCount = 0;
    $safe = [];
    foreach (statements5d($sql) as $s) {
        if (preg_match('/^CREATE\s+DATABASE\s+`([a-z0-9_]+)`\s+CHARACTER\s+SET\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci$/i', $s, $m)) {
            $sourceCreate = strtolower($m[1]); ++$createCount;
            if (!in_array($sourceCreate, $allowedSources, true)) throw new RuntimeException('Sumber CREATE DATABASE tidak diizinkan.');
            continue; // selalu diabaikan
        }
        if (preg_match('/^USE\s+`([a-z0-9_]+)`$/i', $s, $m)) {
            $sourceUse = strtolower($m[1]); ++$useCount;
            if (!in_array($sourceUse, $allowedSources, true)) throw new RuntimeException('Sumber USE tidak diizinkan.');
            continue; // selalu diabaikan
        }
        if (preg_match('/^SET\s+NAMES\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci$/i', $s)
            || preg_match('/^SET\s+time_zone\s*=\s*\'\+00:00\'$/i', $s)) {
            $safe[] = $s;
            continue;
        }
        if (!preg_match('/^CREATE\s+TABLE\s+`([a-z_]+)`\s*\(/i', $s, $m)) {
            throw new RuntimeException('Perintah tidak diizinkan dalam schema dasar: ' . substr($s, 0, 100));
        }
        $t = strtolower($m[1]);
        if (!in_array($t, $tables, true) || isset($seen[$t])) throw new RuntimeException('Tabel skema dasar asing atau duplikat: ' . $t);
        if (preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i', $s)) throw new RuntimeException('Qualified table tidak diizinkan: ' . $t);
        if (!preg_match('/\)\s*ENGINE=InnoDB\b/i', $s)) throw new RuntimeException('Tabel dasar bukan InnoDB: ' . $t);
        $seen[$t] = true;
        $safe[] = $s;
    }
    if (count($seen) !== 18 || count(array_diff($tables, array_keys($seen))) !== 0
        || $createCount !== 1 || $useCount !== 1 || $sourceCreate !== $sourceUse) {
        throw new RuntimeException('Skema dasar 18 tabel tidak valid.');
    }
    return $safe;
}
function migration5d(string $file): array
{
    $sql = file_get_contents($file);
    if (!is_string($sql)) throw new RuntimeException('Gagal membaca migrasi 5C23.');
    $expected = ['staff_audit_logs','replacement_cases'];
    $seen = [];
    foreach (statements5d($sql) as $s) {
        if (!preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`(staff_audit_logs|replacement_cases)`\s*\(/i', $s, $m)) {
            throw new RuntimeException('Perintah migrasi di luar allowlist: ' . substr($s, 0, 100));
        }
        $t = strtolower($m[1]);
        if (isset($seen[$t]) || preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i', $s)) {
            throw new RuntimeException('Duplikat atau prefix database pada: ' . $t);
        }
        if (!preg_match('/\)\s*ENGINE=InnoDB\b/i', $s) || !str_contains($s, 'FOREIGN KEY')) {
            throw new RuntimeException('Struktur tabel tambahan tidak sesuai: ' . $t);
        }
        $seen[$t] = $s;
    }
    if (array_keys($seen) !== $expected) throw new RuntimeException('Migrasi harus memiliki 2 tabel berurutan.');
    // Validasi kontrak yang digunakan model agar mismatch tidak menampilkan PASS palsu.
    foreach (['maintenance_record_id','quantity','status','created_by_user_id','closed_by_user_id'] as $column) {
        if (!str_contains($seen['replacement_cases'], '`' . $column . '`')) throw new RuntimeException('Kolom penggantian hilang: ' . $column);
    }
    if (!str_contains($seen['staff_audit_logs'], 'actor_user_id')) throw new RuntimeException('Kolom audit hilang.');
    return array_values($seen);
}

