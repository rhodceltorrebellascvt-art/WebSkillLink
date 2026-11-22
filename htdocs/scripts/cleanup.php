<?php
/** Optional cron maintenance: delete expired tokens and outdated security counters. */
if(PHP_SAPI!=='cli')exit("CLI only.\n");
require_once dirname(__DIR__).'/src/config.php';
require_once dirname(__DIR__).'/src/db.php';
$pdo=db();$pdo->prepare('DELETE FROM email_tokens WHERE expires_at<?')->execute([time()-86400]);
$pdo->prepare('DELETE FROM auth_attempts WHERE attempted_at<?')->execute([time()-86400]);
$pdo->prepare('DELETE FROM email_events WHERE attempted_at<?')->execute([time()-86400]);
echo "Expired security records cleaned.\n";
