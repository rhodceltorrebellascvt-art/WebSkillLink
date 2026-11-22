<?php
/** Explicit, secure CLI promotion; the account must already exist and be verified. */
if (PHP_SAPI !== 'cli') exit("CLI only.\n");
require_once dirname(__DIR__).'/src/db.php';
$email=strtolower(trim($argv[1]??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Usage: php scripts/make-admin.php verified-email@example.com\n");
$stmt=db()->prepare('UPDATE users SET is_admin=1 WHERE email=? AND email_verified_at IS NOT NULL');
$stmt->execute([$email]);
if ($stmt->rowCount()===0) exit("No verified matching account found (or already administrator).\n");
echo "Verified account promoted to administrator.\n";
