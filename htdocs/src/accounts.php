<?php
/** Verification and reset links contain raw random bytes; only SHA-256 hashes are stored. */
function issue_email_token(int $userId, string $purpose): string
{
    $token=bin2hex(random_bytes(32));
    $expires=time()+($purpose==='verify' ? 86400 : 3600);
    $stmt=db()->prepare('INSERT INTO email_tokens(user_id,purpose,token_hash,expires_at,sent_at) VALUES (?,?,?,?,?)
        ON CONFLICT(user_id,purpose) DO UPDATE SET token_hash=excluded.token_hash,expires_at=excluded.expires_at,sent_at=excluded.sent_at');
    $stmt->execute([$userId,$purpose,hash('sha256',$token),$expires,time()]);
    return $token;
}
/** Existing password-reset email links remain supported. Verification uses OTP below. */
function deliver_account_link(array $user, string $purpose): bool
{
    if ($purpose !== 'reset') throw new InvalidArgumentException('Use send_verification_otp for verification.');
    $token=issue_email_token((int)$user['id'],'reset');
    $href=app_url('reset-password.php?token='.$token);
    $subject='Reset your SkillLink password';
    $body="Hello {$user['name']},\n\nReset your SkillLink password by opening this link within 1 hour:\n{$href}\n\nIf you didn't request this, ignore this message.";
    return safe_send_account_email($user['email'],$subject,$body);
}
function safe_send_account_email(string $address, string $subject, string $body): bool
{
    try {
        $ok=send_skilllink_email($address,$subject,$body);
        if (!$ok) error_log('SkillLink mail send failure: MAILER_RETURNED_FALSE');
        return $ok;
    } catch (Throwable $e) {
        $message=strtolower($e->getMessage());
        $reason=(str_contains($message,'authenticat') || str_contains($message,'535')) ? 'SMTP_AUTHENTICATION_FAILED'
            : ((str_contains($message,'connect') || str_contains($message,'timeout')) ? 'SMTP_CONNECTION_FAILED' : 'OTHER_MAIL_ERROR');
        error_log('SkillLink mail send failure: '.$reason);
        $logFile=dirname(__DIR__).'/storage/mail-diagnostic.log';
        if (is_dir(dirname($logFile)) && is_writable(dirname($logFile))) {
            error_log(date('c').' '.$reason.PHP_EOL,3,$logFile);
        }
        return false;
    }
}
/** Dedicated OTP tables are created without touching existing users or bookings. */
function ensure_otp_tables(): void
{
    static $ready=false;
    if ($ready) return;
    $pdo=db();
    $pdo->exec('CREATE TABLE IF NOT EXISTS verification_otps (
        user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
        otp_hash TEXT NOT NULL, expires_at INTEGER NOT NULL,
        failed_attempts INTEGER NOT NULL DEFAULT 0, issued_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS verification_otp_sends (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        ip_hash TEXT NOT NULL, sent_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_otp_sends_user_time ON verification_otp_sends(user_id,sent_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_otp_sends_ip_time ON verification_otp_sends(ip_hash,sent_at)');
    $ready=true;
}
/** Returns absolute Unix timestamp and send count. All limits are enforced by the server. */
function otp_resend_status(int $userId): array
{
    ensure_otp_tables();
    $now=time();
    $ipHash=hash('sha256',$_SERVER['REMOTE_ADDR']??'cli');
    $stmt=db()->prepare('SELECT sent_at FROM verification_otp_sends WHERE user_id=? AND sent_at>? ORDER BY sent_at ASC');
    $stmt->execute([$userId,$now-3600]);
    $sent=array_map('intval',$stmt->fetchAll(PDO::FETCH_COLUMN));
    $stmt=db()->prepare('SELECT COUNT(*) FROM verification_otp_sends WHERE ip_hash=? AND sent_at>?');
    $stmt->execute([$ipHash,$now-3600]);
    $ipCount=(int)$stmt->fetchColumn();
    $count=count($sent);
    $available=$now;
    if ($count===1) $available=max($available,$sent[0]+60);
    if ($count===2) $available=max($available,$sent[1]+120);
    if ($count>=3) $available=max($available,end($sent)+3600);
    if ($ipCount>=12) $available=max($available,$now+3600);
    return ['next_at'=>$available,'sent_count'=>min(3,$count),'remaining'=>max(0,$available-$now)];
}
/** Creates a six-digit code; only its password hash is persisted. */
function send_verification_otp(array $user): array
{
    ensure_otp_tables();
    $pdo=db();$now=time();$uid=(int)$user['id'];
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $check=$pdo->prepare('SELECT email_verified_at FROM users WHERE id=?');
        $check->execute([$uid]);
        $verified=$check->fetchColumn();
        if ($verified===false || $verified!==null) {
            $pdo->exec('COMMIT');return ['sent'=>false,'reason'=>'already_verified'];
        }
        $state=otp_resend_status($uid);
        if ($state['remaining']>0) {
            $pdo->exec('COMMIT');return ['sent'=>false,'reason'=>'cooldown','state'=>$state];
        }
        $code=(string)random_int(100000,999999);
        $hashed=password_hash($code,PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO verification_otps(user_id,otp_hash,expires_at,failed_attempts,issued_at) VALUES(?,?,?,?,?)
            ON CONFLICT(user_id) DO UPDATE SET otp_hash=excluded.otp_hash,expires_at=excluded.expires_at,failed_attempts=0,issued_at=excluded.issued_at')
            ->execute([$uid,$hashed,$now+600,0,$now]);
        $pdo->prepare('INSERT INTO verification_otp_sends(user_id,ip_hash,sent_at) VALUES (?,?,?)')
            ->execute([$uid,hash('sha256',$_SERVER['REMOTE_ADDR']??'cli'),$now]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {if ($pdo->inTransaction())$pdo->exec('ROLLBACK');throw $e;}
    $body="Hello {$user['name']},\n\nYour SkillLink email verification code is: {$code}\n\nIt expires in 10 minutes. Never share this code. If you didn't register, ignore this message.";
    $ok=safe_send_account_email($user['email'],'Your SkillLink verification code',$body);
    return ['sent'=>$ok,'reason'=>$ok?'sent':'send_failed','state'=>otp_resend_status($uid)];
}
/** Atomic verify and attempt counting; no plaintext OTP stored in the database. */
function verify_email_otp(int $userId,string $code): string
{
    ensure_otp_tables();
    if (!preg_match('/^[0-9]{6}$/D',$code)) return 'invalid';
    $pdo=db();$pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt=$pdo->prepare('SELECT otp_hash,expires_at,failed_attempts FROM verification_otps WHERE user_id=?');
        $stmt->execute([$userId]);$otp=$stmt->fetch();
        if (!$otp || (int)$otp['expires_at']<time()) $status='expired';
        elseif ((int)$otp['failed_attempts']>=5) $status='locked';
        elseif (!password_verify($code,$otp['otp_hash'])) {
            $pdo->prepare('UPDATE verification_otps SET failed_attempts=failed_attempts+1 WHERE user_id=?')->execute([$userId]);
            $status=((int)$otp['failed_attempts']+1>=5)?'locked':'invalid';
        } else {
            $pdo->prepare('UPDATE users SET email_verified_at=CURRENT_TIMESTAMP WHERE id=? AND email_verified_at IS NULL')->execute([$userId]);
            $pdo->prepare('DELETE FROM verification_otps WHERE user_id=?')->execute([$userId]);
            $pdo->prepare("DELETE FROM email_tokens WHERE user_id=? AND purpose='verify'")->execute([$userId]);
            $status='verified';
        }
        $pdo->exec('COMMIT');return $status;
    } catch (Throwable $e) {if ($pdo->inTransaction())$pdo->exec('ROLLBACK');throw $e;}
}
/**
 * Rate-limit password reset (and other email events) without having one person
 * on a shared Wi-Fi network exhaust another user's per-email allowance.
 *
 * Per email + action: 5 requests in a rolling hour, at least 60 seconds apart.
 * Per IP + action: 30 requests in a rolling hour across all addresses.
 * Both counters live in SQLite and work across devices; this is intentional.
 * The write transaction prevents simultaneous requests from bypassing limits.
 */
function rate_limited_email_event(string $email, string $action): bool
{
    $pdo = db();
    $now = time();
    $emailHash = hash('sha256', strtolower(trim($email)));
    $ipHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'cli');
    $perEmailHourlyLimit = 5;
    $perIpHourlyLimit = 30;
    $emailCooldownSeconds = 60;

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*), MAX(attempted_at) FROM email_events
                              WHERE action = ? AND email_hash = ? AND attempted_at > ?');
        $stmt->execute([$action, $emailHash, $now - 3600]);
        [$emailCount, $lastEmailAttempt] = $stmt->fetch(PDO::FETCH_NUM);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM email_events
                              WHERE action = ? AND ip_hash = ? AND attempted_at > ?');
        $stmt->execute([$action, $ipHash, $now - 3600]);
        $ipCount = (int)$stmt->fetchColumn();

        $blocked = ((int)$emailCount >= $perEmailHourlyLimit)
            || ($lastEmailAttempt !== null && (int)$lastEmailAttempt > $now - $emailCooldownSeconds)
            || ($ipCount >= $perIpHourlyLimit);

        if (!$blocked) {
            $stmt = $pdo->prepare('INSERT INTO email_events(email_hash, ip_hash, action, attempted_at)
                                   VALUES (?, ?, ?, ?)');
            $stmt->execute([$emailHash, $ipHash, $action, $now]);
        }
        $pdo->exec('COMMIT');
        return $blocked;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function consume_email_token(string $token, string $purpose): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    $pdo=db(); $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt=$pdo->prepare('SELECT u.id,u.email,u.name FROM email_tokens t JOIN users u ON u.id=t.user_id
           WHERE t.token_hash=? AND t.purpose=? AND t.expires_at>?');
        $stmt->execute([hash('sha256',$token),$purpose,time()]);
        $user=$stmt->fetch() ?: null;
        if ($user && $purpose==='verify') {
            $pdo->prepare('UPDATE users SET email_verified_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$user['id']]);
            $pdo->prepare('DELETE FROM email_tokens WHERE user_id=? AND purpose=?')->execute([$user['id'],'verify']);
        }
        $pdo->exec('COMMIT');
        return $user;
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->exec('ROLLBACK'); throw $e; }
}
