<?php
require_once __DIR__.'/../src/bootstrap.php';
header('Cache-Control: no-store, private');
$token=(string)($_POST['token']??$_GET['token']??'');
$valid=preg_match('/^[a-f0-9]{64}$/D',$token)===1;
$stmt=db()->prepare('SELECT t.user_id FROM email_tokens t WHERE t.token_hash=? AND t.purpose=? AND t.expires_at>?');
$stmt->execute([$valid?hash('sha256',$token):'', 'reset',time()]);
$valid=$valid&&(bool)$stmt->fetchColumn();
$error='';$success=false;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm']??'');
    if(!$valid)$error='This reset link has expired or is invalid.';
    elseif($problem=password_problem($password))$error=$problem;
    elseif(!hash_equals($password,$confirm))$error='Passwords do not match.';
    else {
        $pdo=db();$pdo->exec('BEGIN IMMEDIATE');
        try {
            $q=$pdo->prepare('SELECT user_id FROM email_tokens WHERE token_hash=? AND purpose=? AND expires_at>?');
            $q->execute([hash('sha256',$token),'reset',time()]);
            $userId=$q->fetchColumn();
            if(!$userId)throw new DomainException('Your reset link is no longer valid.');
            $pdo->prepare('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?')
                ->execute([password_hash($password,PASSWORD_DEFAULT),$userId]);
            $pdo->prepare("DELETE FROM email_tokens WHERE user_id=? AND purpose='reset'")->execute([$userId]);
            $pdo->exec('COMMIT');
            unset($_SESSION['user_id'],$_SESSION['session_version']);
            $success=true;
        } catch(Throwable $e) {if($pdo->inTransaction())$pdo->exec('ROLLBACK');$error='Could not reset password. Request a new link.';}
    }
}
page_header('Set a new password'); ?>
<section class="panel state-card"><div class="state-icon">🔒</div>
<?php if($success):?><h1>Password updated</h1><p>Your password has been reset. You can now sign in with your new password.</p><a href="/login.php" class="button">Sign in</a>
<?php elseif(!$valid):?><h1>Link expired or invalid</h1><p>Request another password reset link.</p><a href="/forgot-password.php" class="button">Request a new link</a>
<?php else: ?><h1>Choose a new password</h1><p>Enter a new secure password for your account.</p>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif?>
<form method="post"><?=csrf_field()?><input type="hidden" name="token" value="<?=h($token)?>">
<label>New password<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
<label>Confirm password<input type="password" name="confirm" minlength="12" maxlength="72" required autocomplete="new-password"></label><button class="button" type="submit">Update password</button></form>
<?php endif ?></section>
<?php page_footer(); ?>
