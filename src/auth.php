<?php
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id,name,email,is_admin,email_verified_at,locality,phone,bio,session_version FROM users WHERE id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if (!$user || (int)($user['session_version']) !== (int)($_SESSION['session_version'] ?? 0)) {
        unset($_SESSION['user_id'],$_SESSION['session_version']);
        return null;
    }
    if (!$user['email_verified_at']) {
        unset($_SESSION['user_id'],$_SESSION['session_version']);
        return null;
    }
    return $user;
}
function require_login(): array
{
    $user = current_user();
    if (!$user) { flash('error','Log in with your verified account to continue.'); redirect('login.php'); }
    return $user;
}
function require_admin(): array
{
    $user = require_login();
    if (!(int)$user['is_admin']) fail('Administrators only.',403);
    return $user;
}
function signed_in_as(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['session_version'] = (int)$user['session_version'];
    unset($_SESSION['pending_email']);
}
function password_problem(string $password): ?string
{
    $length = function_exists('mb_strlen') ? mb_strlen($password,'UTF-8') : strlen($password);
    if ($length < 12 || strlen($password) > 72) return 'Use at least 12 characters and at most 72 UTF-8 bytes.';
    $groups = (int)(bool)preg_match('/[a-z]/',$password) + (int)(bool)preg_match('/[A-Z]/',$password)
            + (int)(bool)preg_match('/[0-9]/',$password) + (int)(bool)preg_match('/[^a-zA-Z0-9]/',$password);
    if ($groups < 3) return 'Add a combination of uppercase, lowercase, numbers or symbols (at least three types).';
    if (preg_match('/password|qwerty|123456|skilllink/i',$password)) return 'Avoid common words or number sequences in your password.';
    return null;
}
function count_login_attempts(string $email, string $ip): int
{
    $pdo=db(); $time=time()-900;
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE attempted_at >= ? AND (email_hash=? OR ip_hash=?)');
    $stmt->execute([$time,hash('sha256',$email),hash('sha256',$ip)]);
    return (int)$stmt->fetchColumn();
}
function record_login_failure(string $email, string $ip): void
{
    $stmt=db()->prepare('INSERT INTO auth_attempts(email_hash,ip_hash,attempted_at) VALUES (?,?,?)');
    $stmt->execute([hash('sha256',$email),hash('sha256',$ip),time()]);
}
function clear_login_failures(string $email): void
{
    db()->prepare('DELETE FROM auth_attempts WHERE email_hash=?')->execute([hash('sha256',$email)]);
}
