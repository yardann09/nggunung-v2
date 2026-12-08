<?php
declare(strict_types=1);
/**
 * Compat Fase 7B-6.2: struktur header tengah digantikan pada 7B-6.3.
 * Gunakan kontrak terbaru agar pengujian regresi tidak menuntut UI usang.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require __DIR__ . '/phase7b63-workspace-header-contract.php';
