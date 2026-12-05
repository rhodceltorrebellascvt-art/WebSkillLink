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
function deliver_account_link(array $user, string $purpose): bool
{
    $token=issue_email_token((int)$user['id'],$purpose);
    $verification=$purpose==='verify';
    $href=app_url(($verification?'verify-email.php':'reset-password.php').'?token='.$token);
    $subject=$verification?'Verify your SkillLink email':'Reset your SkillLink password';
    $body=$verification
        ? "Hello {$user['name']},\n\nConfirm your SkillLink email by opening this link within 24 hours:\n{$href}\n\nIf you didn't register, ignore this message."
        : "Hello {$user['name']},\n\nReset your SkillLink password by opening this link within 1 hour:\n{$href}\n\nIf you didn't request this, ignore this message.";
    try { return send_skilllink_email($user['email'],$subject,$body); }
    catch (Throwable $e) { error_log('SkillLink mail send failure: '.get_class($e)); return false; }
}
function rate_limited_email_event(string $email, string $action): bool
{
    $pdo=db(); $ip=$_SERVER['REMOTE_ADDR'] ?? 'cli'; $now=time();
    $em=hash('sha256',strtolower(trim($email))); $ipHash=hash('sha256',$ip);
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM email_events WHERE action=? AND attempted_at>? AND (email_hash=? OR ip_hash=?)');
    $stmt->execute([$action,$now-3600,$em,$ipHash]);
    if ((int)$stmt->fetchColumn() >= 5) return true;
    $stmt=$pdo->prepare('SELECT MAX(attempted_at) FROM email_events WHERE action=? AND email_hash=?');
    $stmt->execute([$action,$em]);
    if ((int)$stmt->fetchColumn()>$now-60) return true;
    $pdo->prepare('INSERT INTO email_events(email_hash,ip_hash,action,attempted_at) VALUES(?,?,?,?)')
        ->execute([$em,$ipHash,$action,$now]);
    return false;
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
