<?php
require_once __DIR__.'/src/bootstrap.php';
$message='';$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $email=strtolower(trim((string)($_POST['email']??'')));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter a valid email address.';
    elseif(rate_limited_email_event($email,'reset')) $error='Too many requests. Try again later.';
    else {
        $stmt=db()->prepare('SELECT id,name,email,email_verified_at FROM users WHERE email=?');
        $stmt->execute([$email]);$user=$stmt->fetch();
        if($user&&$user['email_verified_at'])deliver_account_link($user,'reset');
        $message='If a verified account exists for that email, a password reset link has been requested.';
    }
}
page_header('Forgot password'); ?>
<section class="panel state-card"><div class="state-icon">↺</div><h1>Reset your password</h1><p>Enter your account email. We'll send a secure password reset link that expires in one hour.</p>
<?php if($message):?><div class="alert alert-success"><?=h($message)?></div><?php endif?>
<?php if($error):?><div class="alert alert-error"><?=h($error)?></div><?php endif?>
<form method="post"><?=csrf_field()?><label>Email address<input type="email" name="email" maxlength="190" required placeholder="name@example.com" autocomplete="email"></label><button class="button" type="submit">Send reset link</button></form><p class="auth-bottom">Haven't verified your email yet? <a href="/verification-pending">Complete email verification</a></p>
<p class="auth-bottom"><a href="/login">Back to login</a></p></section>
<?php page_footer(); ?>
