-- Diagnostic-only verification of an isolated Nggunung.id V2 database.
-- READ ONLY. Run after successful import, never as a substitute for server testing.
SELECT TABLE_SCHEMA AS database_name, COUNT(*) AS jumlah_tabel
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'nggunung_v2_clean' AND TABLE_TYPE = 'BASE TABLE'
GROUP BY TABLE_SCHEMA;

SELECT TABLE_NAME AS nama_tabel, ENGINE AS engine
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'nggunung_v2_clean' AND TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'nggunung_v2_clean' AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
