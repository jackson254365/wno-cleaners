<?php
/**
 * Command-line installer:   php database/install.php            (uses .env - MySQL)
 *                           php database/install.php --sqlite    (quick local test database)
 * Creates all tables and loads the seed data (admin user, products, locations, education topics).
 * Shared hosting without SSH? Import database/wildnout.sql with phpMyAdmin instead.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../src/bootstrap.php';

if (in_array('--sqlite', $argv, true)) {
    env_store(array_merge(env_store(), ['DB_DRIVER' => 'sqlite']));
}
$driver = db_driver_name();
function db_driver_name(): string { return (string) env('DB_DRIVER', 'mysql'); }

$schemaFile = __DIR__ . '/schema.' . ($driver === 'sqlite' ? 'sqlite' : 'mysql') . '.sql';
echo "Installing into $driver database...\n";
$pdo = db();
$sql = file_get_contents($schemaFile);
// Split on semicolons that end a statement (schema has no semicolons inside strings)
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
    $stmt = preg_replace('/^--.*$/m', '', $stmt);
    if (trim($stmt) !== '') { $pdo->exec($stmt); }
}
foreach (['users' => 'users', 'locations' => 'locations', 'products' => 'products', 'education_topics' => 'education'] as $table => $seed) {
    $rows = require __DIR__ . "/seeds/$seed.php";
    $pdo->beginTransaction();
    foreach ($rows as $r) { db_insert($table, $r); }
    $pdo->commit();
    printf("  %-18s %d rows\n", $table, count($rows));
}
echo "\nDone. Sign in at /admin/login.php with admin@wildnout.co.ke / ChangeMe@2026 (you must change it at first login).\n";
