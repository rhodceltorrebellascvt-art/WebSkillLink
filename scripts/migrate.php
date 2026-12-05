<?php
/** Run in shell: php scripts/migrate.php. Adds new features without replacing user data. */
if (PHP_SAPI !== 'cli') exit("CLI only.\n");
if (!extension_loaded('pdo_sqlite')) exit("ERROR: Enable PDO_SQLITE first.\n");
$root=dirname(__DIR__); $file=$root.'/database/skilllink.sqlite';
if (!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
$pdo=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys=ON');
function add_column(PDO $pdo,string $table,string $column,string $definition): void {
    $rows=$pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return;
    foreach ($rows as $r) if ($r['name']===$column) return;
    $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
}
$pdo->exec('BEGIN IMMEDIATE');
try {
    add_column($pdo,'users','email_verified_at','TEXT DEFAULT NULL');
    add_column($pdo,'users','locality',"TEXT NOT NULL DEFAULT ''");
    add_column($pdo,'users','phone',"TEXT NOT NULL DEFAULT ''");
    add_column($pdo,'users','bio',"TEXT NOT NULL DEFAULT ''");
    add_column($pdo,'users','session_version','INTEGER NOT NULL DEFAULT 1');
    add_column($pdo,'posts','is_hidden','INTEGER NOT NULL DEFAULT 0 CHECK(is_hidden IN (0,1))');
    $schema=file_get_contents($root.'/database/schema.sql');
    if ($schema===false) throw new RuntimeException('Schema not found.');
    $pdo->exec($schema);
    $pdo->exec('COMMIT');
} catch(Throwable $e){if($pdo->inTransaction())$pdo->exec('ROLLBACK'); throw $e;}
@chmod($file,0600);
echo "Schema ready. No accounts or posts were seeded.\n";
