<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        exit('Database extension PDO_SQLITE is unavailable. Contact the website administrator.');
    }
    $file = config('DB_PATH', dirname(__DIR__) . '/database/skilllink.sqlite');
    if (!is_file($file)) {
        http_response_code(500);
        exit('Database is not initialized. Contact the website administrator.');
    }
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys=ON');
    $pdo->exec('PRAGMA busy_timeout=5000');
    return $pdo;
}
