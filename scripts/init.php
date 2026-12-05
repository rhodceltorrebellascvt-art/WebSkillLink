<?php
/** Run from the project root: php scripts/init.php */
if (PHP_SAPI !== 'cli') exit("This script is CLI only.\n");
if (!extension_loaded('pdo_sqlite')) exit("ERROR: PDO_SQLITE not installed/enabled. Enable it in php.ini and restart terminal.\n");
$root = dirname(__DIR__);
$file = $root . '/database/skilllink.sqlite';
$schema = file_get_contents($root . '/database/schema.sql');
if ($schema === false) exit("Schema file missing.\n");
$pdo = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec($schema);
$pdo->exec('PRAGMA foreign_keys = ON');
echo "SkillLink database initialized at: $file\n";
echo "Next: php scripts/seed.php (optional), then php -S localhost:8000 -t public\n";
