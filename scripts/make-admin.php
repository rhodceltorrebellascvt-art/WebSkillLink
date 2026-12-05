<?php
/** Local classroom setup only: register the account first, then promote by email. */
if (PHP_SAPI !== 'cli') exit("CLI only.\n");
require_once dirname(__DIR__) . '/src/db.php';
$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Usage: php scripts/make-admin.php your-email@example.test\n");
$stmt = db()->prepare('UPDATE users SET is_admin=1 WHERE email=?');
$stmt->execute([$email]);
if ($stmt->rowCount() === 0) exit("No matching account found (or already admin). Register first.\n");
echo "Made $email a read-only admin. Refresh your dashboard.\n";
