<?php
require_once __DIR__.'/src/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error='';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $name=trim((string)($_POST['name']??''));
    $email=strtolower(trim((string)($_POST['email']??'')));
    $password=(string)($_POST['password']??'');
    $confirm=(string)($_POST['confirm']??'');
    if ($name===''||strlen($name)>100) $error='Enter your full name (maximum 100 characters).';
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190) $error='Enter a valid email address.';
    elseif ($problem=password_problem($password)) $error=$problem;
    elseif (!hash_equals($password,$confirm)) $error='Passwords do not match.';
    elseif (rate_limited_email_event($email,'register')) $error='Too many signup attempts. Try again later.';
    else {
        try {
            $stmt=db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $user=['id'=>(int)db()->lastInsertId(),'name'=>$name,'email'=>$email];
            $_SESSION['pending_email']=$email;
            // Registration has been saved. An email/OTP failure must not leave
            // the browser on a failed registration POST or encourage duplicates.
            try {
                $otpResult = send_verification_otp($user);
                if (!empty($otpResult['sent'])) {
                    flash('success', 'Account created! Check your email for your 6-digit verification code.');
                } else {
                    flash('error', 'Account created, but the verification code could not be sent. You can request another code when the cooldown permits.');
                }
            } catch (Throwable $mailError) {
                // Don't expose SMTP errors, tokens or personal data to visitors.
                error_log('SkillLink registration OTP setup/send failed: ' . get_class($mailError));
                flash('error', 'Account created, but we could not start email verification. Please use Resend code on the next page.');
            }
            redirect('verification-pending.php');
        } catch(PDOException $e) {
            // Do not display database exception details.
            $error='This email may already be registered. Try logging in or resetting your password.';
        }
    }
}
page_header('Create your account');
?>
<section class="auth-shell"><div class="auth-side"><div><p class="eyebrow">JOIN SKILLLINK</p><h2>Your skills. Your community. More opportunities.</h2><p>Create one account to find skilled help and share your availability.</p></div><div class="auth-points"><span>Find trusted local connections</span><span>Manage jobs and availability</span><span>Secure, verified email accounts</span></div></div>
<div class="auth-main"><h1>Get started</h1><p>Create your free SkillLink account.</p>
<?php if($error): ?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif ?>
<form method="post" autocomplete="on"><?=csrf_field()?>
<label>Full name<input type="text" name="name" maxlength="100" required autocomplete="name" placeholder="Your full name" value="<?=h($_POST['name']??'')?>"></label>
<label>Email address<input type="email" name="email" maxlength="190" required autocomplete="email" placeholder="name@example.com" value="<?=h($_POST['email']??'')?>"></label>
<label>Password<div class="password-row"><input id="new-password" name="password" data-password-strength type="password" minlength="12" maxlength="72" required autocomplete="new-password" placeholder="Create a strong password"><button type="button" data-toggle-password="new-password" aria-label="Show password">Show</button></div><div class="password-meter" data-strength-meter role="progressbar" aria-label="Password strength" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div></div></div><div class="strength-info"><span data-strength-label>Enter a secure password</span></div><div class="field-hint" data-password-hint>Use at least 12 characters.</div></label>
<label>Confirm password<input type="password" name="confirm" minlength="12" maxlength="72" required autocomplete="new-password" placeholder="Re-enter your password"></label>
<button class="button" type="submit">Create account →</button></form>
<p class="auth-bottom">Already registered? <a href="/login.php">Sign in</a></p><p class="fineprint">We'll email you a 6-digit verification code before you can use marketplace features.</p></div></section>
<?php page_footer(); ?>
