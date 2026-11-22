<?php
/** Preflight check; run from the hosting SSH shell. Prints no passwords. */
if(PHP_SAPI!=='cli')exit("CLI only.\n");
require_once dirname(__DIR__).'/src/config.php';
$root=dirname(__DIR__);
function preflight(string $name,bool $ok,string $suggestion=''): void {
    echo ($ok?'[OK] ':'[FAIL] ').$name.($ok?'':' — '.$suggestion)."\n";
}
preflight('PHP 8.1+',version_compare(PHP_VERSION,'8.1.0','>='),'Select a newer PHP version.');
preflight('PDO SQLite',extension_loaded('pdo_sqlite'),'Enable extension=pdo_sqlite.so in Environment > PHP.');
preflight('OpenSSL',extension_loaded('openssl'),'Enable openssl extension.');
preflight('Public APP_URL begins https://',str_starts_with(config('APP_URL'),'https://'),'Edit APP_URL in .env.');
preflight('Production environment',is_production(),'Set APP_ENV=production.');
$database=$root.'/database/skilllink.sqlite';
preflight('SQLite database initialized',is_file($database),'Run php scripts/init.php.');
preflight('Writable database directory',is_writable($root.'/database'),'Fix file permissions for the hosting account.');
$mode=config('MAIL_TRANSPORT','smtp');
preflight('Production-safe email transport',in_array($mode,['smtp','php_mail'],true),'Use smtp or php_mail; log is local-only.');
if($mode==='smtp'){
    preflight('PHPMailer installed',is_file($root.'/vendor/autoload.php'),'Run composer install --no-dev.');
    preflight('SMTP configured',config('SMTP_HOST')!=='' && config('SMTP_USER')!=='' && config('SMTP_PASS')!=='','Set SMTP_HOST, SMTP_USER and SMTP_PASS in .env.');
}
preflight('Sender configured',filter_var(config('MAIL_FROM'),FILTER_VALIDATE_EMAIL)!==false,'Set MAIL_FROM to a valid sender email.');
preflight('Private config not inside public',!is_file($root.'/public/.env'),'Never put .env under public/.');
echo "Run tests/test-workflows.php after the PHP extensions are enabled.\n";
