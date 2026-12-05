<?php
/** Local SQLite connection; the database is intentionally outside /public. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        exit('PDO_SQLITE is not enabled. Enable pdo_sqlite in PHP, then restart your local server.');
    }
    $file = dirname(__DIR__) . '/database/skilllink.sqlite';
    if (!is_file($file)) {
        http_response_code(500);
        exit('Database not initialized. Run: php scripts/init.php (from the project root).');
    }
    $pdo = new PDO('sqlite:' . $file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}
