<?php
declare(strict_types=1);

/**
 * Verifikasi skema NGGUNUNG.ID V2 setelah migrasi Fase 5C2 + 5C3.
 * READ-ONLY: hanya SELECT dari information_schema dan SELECT DATABASE().
 * Tidak ada DDL, DML, atau perubahan database.
 *
 * Gunakan:
 *   php tests/verify-db.php
 *   php tests/verify-db.php --self-test
 * 
 */



if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$baseTables = [
    'articles', 'booking_allocations', 'booking_code_sequences',
    'booking_contacts', 'booking_events', 'booking_return_items',
    'booking_returns', 'bookings', 'cancellation_requests', 'categories',
    'inventory', 'inventory_movements', 'maintenance_records',
    'package_components', 'product_images', 'products',
    'return_appointments', 'users',
];
$phase5c23Tables = ['staff_audit_logs', 'replacement_cases'];
$phase6aTables = ['login_rate_limits'];
$requiredColumns = [
    'staff_audit_logs' => [
        'id', 'actor_user_id', 'action', 'target_type', 'target_id',
        'details', 'created_at',
    ],
    'replacement_cases' => [
        'id', 'maintenance_record_id', 'quantity', 'reason', 'status',
        'created_by_user_id', 'closed_by_user_id', 'created_at',
        'closed_at', 'resolution_note',
    ],


'login_rate_limits' => [
    'scope',
    'identity_hash',
    'failed_attempts',
    'window_started_at',
    'last_failed_at',
],

];
$expectedNewFks = [
    'staff_audit_logs.actor_user_id>users.id',
    'replacement_cases.maintenance_record_id>maintenance_records.id',
    'replacement_cases.created_by_user_id>users.id',
    'replacement_cases.closed_by_user_id>users.id',
];

/**
 * @param array<string,string> $engines table_name => engine
 * @param list<array{table:string,column:string,ref_table:string,ref_column:string}> $fks
 * @param array<string,list<string>> $columns
 * @return list<string> masalah skema, kosong berarti lolos
 */
function verifyV2Schema(
    string $database,
    array $engines,
    array $fks,
    array $columns,
    array $baseTables,
    array $phase5c23Tables,
    array $phase6aTables,
    array $requiredColumns,
    array $expectedNewFks
): array {
    $errors = [];
    if ($database !== 'nggunung_v2_clean') {
        $errors[] = 'Database aktif harus `nggunung_v2_clean`.';
    }

    $expectedTables = array_merge(
    $baseTables,
    $phase5c23Tables,
    $phase6aTables
);
    $actualTables = array_keys($engines);
    $missingTables = array_values(array_diff($expectedTables, $actualTables));
    $extraTables = array_values(array_diff($actualTables, $expectedTables));
    if ($missingTables) {
        $errors[] = 'Tabel hilang: ' . implode(', ', $missingTables);
    }
    if ($extraTables) {
        $errors[] = 'Tabel tak dikenal dalam DB V2: ' . implode(', ', $extraTables);
    }
    foreach ($engines as $name => $engine) {
        if (strcasecmp($engine, 'InnoDB') !== 0) {
            $errors[] = "Engine tabel $name bukan InnoDB: $engine";
        }
    }

    $baseFks = 0;
    $newFks = [];
    foreach ($fks as $fk) {
        if (in_array($fk['table'], $phase5c23Tables, true)) {
            $newFks[] = $fk['table'] . '.' . $fk['column'] . '>' . $fk['ref_table'] . '.' . $fk['ref_column'];
        } elseif (in_array($fk['table'], $baseTables, true)) {
            ++$baseFks;
        } else {
            $errors[] = 'FK berasal dari tabel yang tidak dikenali: ' . $fk['table'];
        }
    }
    if ($baseFks !== 30) {
        $errors[] = "FK tabel dasar berjumlah $baseFks; seharusnya 30.";
    }
    if (count($fks) !== 34) {
        $errors[] = 'Total FK ' . count($fks) . '; seharusnya 34.';
    }
    sort($newFks);
    $expectedFks = $expectedNewFks;
    sort($expectedFks);
    if ($newFks !== $expectedFks) {
        $missingFks = array_values(array_diff($expectedFks, $newFks));
        $extraFks = array_values(array_diff($newFks, $expectedFks));
        if ($missingFks) {
            $errors[] = 'Relasi Fase 5C2–5C3 hilang: ' . implode(', ', $missingFks);
        }
        if ($extraFks) {
            $errors[] = 'Relasi Fase 5C2–5C3 berbeda: ' . implode(', ', $extraFks);
        }
    }

    foreach ($requiredColumns as $table => $required) {
        $actual = $columns[$table] ?? [];
        $missing = array_values(array_diff($required, $actual));
        if ($missing) {
            $errors[] = "Kolom $table hilang: " . implode(', ', $missing);
        }
    }
    return $errors;
}

if (($argv[1] ?? '') === '--self-test') {
    $tables = array_fill_keys(
    array_merge($baseTables, $phase5c23Tables, $phase6aTables),
    'InnoDB'
);
    $fks = [];
    for ($i = 0; $i < 30; ++$i) {
        $fks[] = [
            'table' => 'bookings', 'column' => 'simulated_' . $i,
            'ref_table' => 'users', 'ref_column' => 'id',
        ];
    }
    foreach ($expectedNewFks as $spec) {
        [$source, $target] = explode('>', $spec);
        [$table, $column] = explode('.', $source);
        [$refTable, $refColumn] = explode('.', $target);
        $fks[] = [
            'table' => $table, 'column' => $column,
            'ref_table' => $refTable, 'ref_column' => $refColumn,
        ];
    }
    $validate = static fn(array $ts, array $fs, array $cs): array => verifyV2Schema(
    'nggunung_v2_clean',
    $ts,
    $fs,
    $cs,
    $baseTables,
    $phase5c23Tables,
    $phase6aTables,
    $requiredColumns,
    $expectedNewFks
);
    $total = 0;
    $passed = 0;
    $test = static function (bool $condition, string $label) use (&$total, &$passed): void {
        ++$total;
        if ($condition) { ++$passed; echo "PASS: $label\n"; }
        else { echo "FAIL: $label\n"; }
    };
    $test($validate($tables, $fks, $requiredColumns) === [], 'Skema Fase 5C2–5C3 valid');
    $wrongTables = $tables;
    unset($wrongTables['replacement_cases']);
    $test($validate($wrongTables, $fks, $requiredColumns) !== [], 'Tabel hilang ditolak');
    $wrongFks = $fks;
    array_pop($wrongFks);
    $test($validate($tables, $wrongFks, $requiredColumns) !== [], 'Relasi hilang ditolak');

$wrongRateColumns = $requiredColumns;
$wrongRateColumns['login_rate_limits'] = [
    'scope',
    'identity_hash',
];

$test(
    $validate($tables, $fks, $wrongRateColumns) !== [],
    'Kolom wajib login_rate_limits hilang ditolak'
);

    $wrongEngines = $tables;
    $wrongEngines['staff_audit_logs'] = 'MyISAM';
    $test($validate($wrongEngines, $fks, $requiredColumns) !== [], 'Engine tidak aman ditolak');
    $wrongColumns = $requiredColumns;
    $wrongColumns['replacement_cases'] = ['id'];
    $test($validate($tables, $fks, $wrongColumns) !== [], 'Kolom wajib hilang ditolak');
    $extraTables = $tables;
    $extraTables['unrecognized_table'] = 'InnoDB';
    $test($validate($extraTables, $fks, $requiredColumns) !== [], 'Tabel tidak dikenali ditolak');
    echo "Ringkasan self-test: $passed/$total PASS (tidak terhubung ke DB).\n";
    exit($passed === $total ? 0 : 1);
}

if (isset($argv[1])) {
    fwrite(STDERR, "Gunakan: php tests/verify-db.php [--self-test]\n");
    exit(2);
}

require dirname(__DIR__) . '/app/bootstrap.php';
try {
    $pdo = \App\Core\Database::connection();
    $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    $tableRows = $pdo->query(
        "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES " .
        "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' " .
        "ORDER BY TABLE_NAME"
    )->fetchAll(\PDO::FETCH_ASSOC);
    $engines = [];
    foreach ($tableRows as $row) {
        $engines[(string) $row['TABLE_NAME']] = (string) $row['ENGINE'];
    }

    $fkRows = $pdo->query(
        "SELECT TABLE_NAME AS `table`, COLUMN_NAME AS `column`, " .
        "REFERENCED_TABLE_NAME AS ref_table, REFERENCED_COLUMN_NAME AS ref_column " .
        "FROM information_schema.KEY_COLUMN_USAGE " .
        "WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL"
    )->fetchAll(\PDO::FETCH_ASSOC);

    
$columnRows = $pdo->query(
    "SELECT TABLE_NAME, COLUMN_NAME " .
    "FROM information_schema.COLUMNS " .
    "WHERE TABLE_SCHEMA = DATABASE() " .
    "AND TABLE_NAME IN (" .
    "'staff_audit_logs', " .
    "'replacement_cases', " .
    "'login_rate_limits'" .
    ")"
)->fetchAll(\PDO::FETCH_ASSOC);

    $columns = [];
    foreach ($columnRows as $row) {
        $columns[(string) $row['TABLE_NAME']][] = (string) $row['COLUMN_NAME'];
    }

    $errors = verifyV2Schema(
    $database,
    $engines,
    $fkRows,
    $columns,
    $baseTables,
    $phase5c23Tables,
    $phase6aTables,
    $requiredColumns,
    $expectedNewFks
);
    $innoDbCount = count(array_filter($engines, static fn(string $v): bool => strcasecmp($v, 'InnoDB') === 0));
    echo "Koneksi PDO: PASS\n";
    echo "Database: $database\n";
    echo 'Tabel: ' . count($engines) . "\n";
    echo "InnoDB: $innoDbCount\n";
    echo 'Foreign key: ' . count($fkRows) . "\n";
    if ($errors !== []) {
        foreach ($errors as $error) { echo "FAIL: $error\n"; }
        echo "Struktur V2 Fase 5C2–5C3: FAIL\n";
        exit(1);
    }
    echo "Struktur dasar (18 tabel, 30 FK): PASS\n";
    echo "Struktur tambahan 5C2–5C3 (2 tabel, 4 FK): PASS\n";
    echo "Tabel tambahan Fase 6A (1 tabel): PASS\n";
    echo "Struktur V2 hingga Fase 6A: PASS\n";
    echo "CHECK ONLY: tidak ada data yang diubah.\n";
} catch (\Throwable $e) {
    fwrite(STDERR, "Koneksi/inspeksi DB: FAIL. Periksa MySQL, pdo_mysql, port, kredensial dan skema V2.\n");
    exit(1);
}
