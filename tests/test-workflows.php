<?php
/** Isolated test database — NEVER writes to the deployed database, NEVER seeds it. */
if(PHP_SAPI!=='cli')exit("CLI only.\n");
$root=dirname(__DIR__);
if(!extension_loaded('pdo_sqlite'))exit("SKIP: pdo_sqlite is not enabled on this PHP installation.\n");
$temp=tempnam(sys_get_temp_dir(),'skilllink-test-');
if(!$temp)exit("Could not create temporary test database.\n");
putenv('APP_ENV=local'); putenv('DB_PATH='.$temp);
putenv('MAIL_TRANSPORT=log');
register_shutdown_function(static function() use($temp) { @unlink($temp); });
require_once $root.'/src/bootstrap.php';
$pdo=new PDO('sqlite:'.$temp,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec(file_get_contents($root.'/database/schema.sql'));
$checks=0;
function check(bool $condition,string $message): void {global $checks;if(!$condition)throw new RuntimeException('FAIL: '.$message);echo "PASS: $message\n";$checks++;}
check(password_problem('hello')!==null,'Weak password rejected');
check(password_problem('V3ryStrong!Passphrase')===null,'Strong password accepted');
$insert=db()->prepare('INSERT INTO users(name,email,password_hash,email_verified_at) VALUES (?,?,?,CURRENT_TIMESTAMP)');
foreach(['alice@example.test','bob@example.test','carla@example.test'] as $i=>$email) {
    $insert->execute(['Member '.$i,$email,password_hash('V3ryStrong!Passphrase',PASSWORD_DEFAULT)]);
}
try {$insert->execute(['Duplicate','ALICE@EXAMPLE.TEST',password_hash('V3ryStrong!Passphrase',PASSWORD_DEFAULT)]);$duplicateBlocked=false;}
catch(PDOException $e){$duplicateBlocked=true;}
check($duplicateBlocked,'Case-insensitive email uniqueness enforced by SQLite');
$date=date('Y-m-d',strtotime('+4 days'));
$post=db()->prepare("INSERT INTO posts(user_id,type,title,category,locality,work_date,start_time,end_time,description) VALUES(1,'JOB','Service','Cleaning','Cavite',?,'09:00','11:00','Do some work')");
$post->execute([$date]);
$req=db()->prepare("INSERT INTO requests(post_id,requester_id,note) VALUES(?,?,?)");
$req->execute([1,2,'Available']);$req->execute([1,3,'Also available']);
accept_request(1,1,1);
check((int)db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn()===1,'Accepting creates one confirmed booking');
check(db()->query('SELECT status FROM requests WHERE id=2')->fetchColumn()==='REJECTED','Competing request automatically rejected');
check(db()->query('SELECT status FROM posts WHERE id=1')->fetchColumn()==='BOOKED','Post marked BOOKED');
$post->execute([$date]);$req->execute([2,2,'Available again']);
try {accept_request(2,3,1);$overlapBlocked=false;}catch(DomainException $e){$overlapBlocked=true;}
check($overlapBlocked,'Overlapping worker booking blocked');
moderate_post(2,1,'HIDE','Inappropriate content');
check((int)db()->query('SELECT is_hidden FROM posts WHERE id=2')->fetchColumn()===1,'Admin can hide a post');
try {accept_request(2,3,1);$hiddenBlocked=false;}catch(DomainException $e){$hiddenBlocked=true;}
check($hiddenBlocked,'Hidden post cannot be booked');
moderate_post(2,1,'RESTORE','Content reviewed and safe');
check((int)db()->query('SELECT is_hidden FROM posts WHERE id=2')->fetchColumn()===0,'Admin can restore a post');
check((int)db()->query('SELECT COUNT(*) FROM moderation_logs')->fetchColumn()===2,'Moderation audit log retained');
$pdo->exec("INSERT INTO users(name,email,password_hash) VALUES('Unverified','unverified@example.test','hash')");
$token=issue_email_token(4,'verify');
check(strlen($token)===64,'Secure random verification token generated');
check(consume_email_token($token,'verify')!==null,'Verification link activates account');
check(consume_email_token($token,'verify')===null,'Verification token cannot be replayed');
check((bool)db()->query('SELECT email_verified_at FROM users WHERE id=4')->fetchColumn(),'Account marked verified');
echo "\nSUCCESS: $checks workflow assertions passed in disposable database.\n";
