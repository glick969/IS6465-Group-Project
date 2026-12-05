<?php
/**
 * Build or rebuild the SQLite database from DB/schema.sql and DB/seed.sql.
 *
 *   php DB/init_db.php           create the database if it does not exist
 *   php DB/init_db.php --reset   delete it and rebuild it with fresh seed data
 *
 * Command line only: the web server must never be able to reset the database.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../helper/db.php';

$reset = in_array('--reset', $argv, true);
if (is_file(KF_DB_FILE)) {
    if (!$reset) {
        echo "Database already exists: " . realpath(KF_DB_FILE) . "\nUse --reset to rebuild it.\n";
        exit(0);
    }
    unlink(KF_DB_FILE);
    echo "Removed the old database.\n";
}

kf_create_database(KF_DB_FILE);
$pdo = kf_connect(KF_DB_FILE);
echo "Created " . realpath(KF_DB_FILE) . "\n";
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$total = 0;
foreach ($tables as $table) {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM "' . $table . '"')->fetchColumn();
    $total += $count;
    printf("  %-22s %4d rows\n", $table, $count);
}
printf("%d tables, %d rows (average %.1f per table)\n", count($tables), $total, $total / max(1, count($tables)));
