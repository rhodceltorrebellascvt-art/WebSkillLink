
<?php
header('Content-Type: text/plain; charset=utf-8');

try {
    $dbPath = __DIR__ . '/database/skilllink.sqlite';

    if (!is_file($dbPath)) {
        throw new Exception('Database file not found.');
    }

    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $db->exec('CREATE TABLE IF NOT EXISTS deployment_test (
        id INTEGER PRIMARY KEY,
        message TEXT NOT NULL
    )');

    $db->exec("INSERT INTO deployment_test (message) VALUES ('Database write successful')");

    echo "SUCCESS: SQLite can read and write.";
} catch (Throwable $e) {
    http_response_code(500);
    echo "FAILED: " . $e->getMessage();
}
