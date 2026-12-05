<?php
/**
 * Shared PDO connection to the Kitten Factory SQLite database.
 *
 * The database file is created automatically from DB/schema.sql and DB/seed.sql
 * the first time any page needs it, so a fresh clone works with no setup step.
 * To rebuild it from scratch, run: php DB/init_db.php --reset
 */
declare(strict_types=1);

const KF_DB_DIR  = __DIR__ . '/../DB';
const KF_DB_FILE = KF_DB_DIR . '/kitten_factory.sqlite';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!is_file(KF_DB_FILE)) {
        kf_create_database(KF_DB_FILE);
    }
    $pdo = kf_connect(KF_DB_FILE);
    return $pdo;
}

function kf_connect(string $path): PDO
{
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');   // SQLite enforces foreign keys only when this is on
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}

/** Build a new database file from the schema and seed scripts. Writes to a temp file first so a failure never leaves a half-built database. */
function kf_create_database(string $path): void
{
    $temp = $path . '.building-' . bin2hex(random_bytes(4));
    try {
        $pdo = kf_connect($temp);
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents(KF_DB_DIR . '/schema.sql'));
        $pdo->exec((string) file_get_contents(KF_DB_DIR . '/seed.sql'));
        $pdo->commit();
        $pdo = null;
        if (!is_file($path)) {           // another request may have finished first
            rename($temp, $path);
        }
    } finally {
        if (is_file($temp)) {
            unlink($temp);
        }
    }
}
