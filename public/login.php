<?php
require_once __DIR__.'/../src/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error='';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $email=strtolower(trim((string)($_POST['email']??'')));
    $password=(string)($_POST['password']??'');
    $ip=$_SERVER['REMOTE_ADDR']??'unknown';
    if (count_login_attempts($email,$ip)>=8) {
        $error='Too many login attempts. Try again in 15 minutes.';
    } else {
        $stmt=db()->prepare('SELECT id,email,name,password_hash,email_verified_at,session_version FROM users WHERE email=?');
        $stmt->execute([$email]); $user=$stmt->fetch();
        if (!$user||!password_verify($password,$user['password_hash'])) {
            record_login_failure($email,$ip);$error='Incorrect email or password.';
        } elseif (!$user['email_verified_at']) {
            clear_login_failures($email);
            $_SESSION['pending_email']=$email;
            flash('error','Please verify your email before logging in.');
            redirect('verification-pending.php');
        } else {
            clear_login_failures($email);
            if (password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);
            }
            signed_in_as($user);
            flash('success','Welcome back to SkillLink!');
            redirect('dashboard.php');
        }
    }
}
page_header('Log in'); ?>
<section class="auth-shell"><div class="auth-side"><div><p class="eyebrow">WELCOME BACK</p><h2>Connect with opportunities in your community.</h2><p>Your SkillLink account brings local workers and clients together.</p></div><div class="auth-points"><span>Post a job or availability</span><span>Request and confirm bookings</span><span>Discuss work in booking messages</span></div></div><div class="auth-main"><h1>Sign in</h1><p>Access your SkillLink dashboard.</p>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif?>
<form method="post"><?=csrf_field()?>
<label>Email address<input type="email" name="email" maxlength="190" required autocomplete="email" placeholder="name@example.com" value="<?=h($_POST['email']??'')?>"></label>
<label>Password<div class="password-row"><input type="password" id="login-password" name="password" required autocomplete="current-password" placeholder="Your password"><button type="button" data-toggle-password="login-password" aria-label="Show password">Show</button></div></label>
<div class="actions align-right"><a href="/forgot-password.php">Forgot password?</a></div>
<button class="button" type="submit">Sign in →</button></form>
<p class="auth-bottom">New to SkillLink? <a href="/register.php">Create an account</a></p>
<p class="auth-bottom"><a href="/verification-pending.php">Resend verification email</a></p>
</div></section>
<?php page_footer(); ?>
