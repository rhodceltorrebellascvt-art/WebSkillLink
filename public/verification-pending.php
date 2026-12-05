<?php
require_once __DIR__.'/../src/bootstrap.php';
if(current_user())redirect('dashboard.php');
$message='';$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $email=strtolower(trim((string)($_POST['email']??'')));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter a valid email address.';
    elseif(rate_limited_email_event($email,'resend')) $error='Please wait before requesting another verification email.';
    else {
        $stmt=db()->prepare('SELECT id,name,email,email_verified_at FROM users WHERE email=?');
        $stmt->execute([$email]);$user=$stmt->fetch();
        if($user&&!$user['email_verified_at']) {
            // We do not disclose whether this email is an existing account.
            deliver_account_link($user,'verify');
        }
        $message='If this email belongs to an unverified account, a verification link has been requested. Check the inbox and spam folder.';
    }
}
page_header('Verify your email'); ?>
<section class="panel state-card"><div class="state-icon">✉</div><h1>Check your inbox</h1><p>We use email verification to protect your SkillLink account. Click the link sent to your email to activate your account. Links expire after 24 hours.</p>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif?>
<?php if($message):?><div class="alert alert-success" role="status"><?=h($message)?></div><?php endif?>
<form method="post"><?=csrf_field()?><label>Email address<input type="email" name="email" value="<?=h($_SESSION['pending_email']??'')?>" autocomplete="email" maxlength="190" required placeholder="name@example.com"></label><button class="button" type="submit">Resend verification email</button></form>
<p class="auth-bottom"><a href="/login.php">Back to sign in</a></p></section>
<?php page_footer(); ?>
