<?php
require_once __DIR__.'/src/bootstrap.php';
header('Cache-Control: no-store, private');
if (current_user()) redirect('dashboard.php');

$message='';
$error='';

// Success screen after verification
$justVerifiedEmail = strtolower(trim((string)($_SESSION['just_verified_email'] ?? '')));
$showVerifiedScreen = (($_GET['verified'] ?? '') === '1' && filter_var($justVerifiedEmail, FILTER_VALIDATE_EMAIL));

if ($showVerifiedScreen) {
    unset($_SESSION['just_verified_email']);

    [$local,$domain] = explode('@', $justVerifiedEmail, 2);
    $maskedVerified = substr($local,0,1).str_repeat('•',min(5,max(2,strlen($local)-1))).'@'.$domain;

    page_header('Email verified');
    ?>
    <section class="panel state-card">
        <div class="state-icon">✓</div>
        <h1>Email verified successfully!</h1>
        <p>Your SkillLink account for <strong><?=h($maskedVerified)?></strong> is now verified.</p>
        <p class="fineprint">    Your account is ready! Click the button below to sign in and start using SkillLink.</p>
        <div style="margin-top:1rem;">
            <a class="button" href="/login.php">Continue to sign in</a>
        </div>
    </section>

    <?php
    page_footer();
    exit;
}

// Never accept an email from the verify/resend form. The pending address lives in the PHP session.
$email=strtolower(trim((string)($_SESSION['pending_email']??'')));
$user=null;
$state=['next_at'=>time(),'sent_count'=>0,'remaining'=>0];

if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $action=(string)($_POST['action']??'');
    if ($action==='recover') {
        $candidate=strtolower(trim((string)($_POST['recovery_email']??'')));
        if (!filter_var($candidate,FILTER_VALIDATE_EMAIL) || strlen($candidate)>190) {
            $error='Enter a valid email address.';
        } else {
            $stmt=db()->prepare('SELECT id,email,email_verified_at FROM users WHERE email=?');
            $stmt->execute([$candidate]);
            $record=$stmt->fetch()?:null;
            // A generic message avoids confirming whether an account exists.
            if ($record && $record['email_verified_at']===null) {
                session_regenerate_id(true);
                $_SESSION['pending_email']=$record['email'];
                $email=strtolower($record['email']);
            }
            $message='If an unverified account matches that address, you can request a new code below.';
        }
    }
}

if (filter_var($email,FILTER_VALIDATE_EMAIL)) {
    $stmt=db()->prepare('SELECT id,name,email,email_verified_at FROM users WHERE email=?');
    $stmt->execute([$email]);
    $user=$stmt->fetch()?:null;
    if (!$user || $user['email_verified_at']!==null) {
        unset($_SESSION['pending_email']);
        $email='';
        $user=null;
    } else {
        $state=otp_resend_status((int)$user['id']);
    }
}

if (($_SERVER['REQUEST_METHOD']??'GET')==='POST' && in_array(($_POST['action']??''),['verify','resend'],true)) {
    if (!$user) {
        $error='Your verification session has expired. Enter your registered email to continue.';
    } elseif ($_POST['action']==='verify') {
        $code=trim((string)($_POST['code']??''));
        $result=verify_email_otp((int)$user['id'],$code);
        if ($result==='verified') {
            unset($_SESSION['pending_email']);
            $_SESSION['just_verified_email'] = $user['email'];
            redirect('verification-pending.php?verified=1');
        }
        $error=match($result) {
            'expired'=>'This code expired. Request a new code.',
            'locked'=>'Too many incorrect attempts. Request a new code when the resend timer ends.',
            default=>'Incorrect code. Please check your email and try again.'
        };
    } else {
        $result=send_verification_otp($user);
        if ($result['reason']==='cooldown') $error='Please wait for the resend timer before requesting another code.';
        elseif (!$result['sent']) $error='The email could not be sent. Please try again after the cooldown.';
        else $message='A new 6-digit code was sent. Your previous code is no longer valid.';
        $state=otp_resend_status((int)$user['id']);
    }
}

// Mask the email while showing enough information for the user to recognize it.
$masked='';
if ($user) {
    [$local,$domain]=explode('@',$email,2);
    $masked=substr($local,0,1).str_repeat('•',min(5,max(2,strlen($local)-1))).'@'.$domain;
}
page_header('Verify your email');
?>
<section class="panel state-card">
<div class="state-icon">✉</div>
<h1>Verify your email</h1>
<p>Enter the 6-digit code sent to your inbox. Each code expires after <strong>10 minutes</strong>.</p>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif?>
<?php if($message):?><div class="alert alert-success" role="status"><?=h($message)?></div><?php endif?>

<?php if ($user): ?>
<div class="fineprint" style="margin-bottom:1rem;">Verification email sent to <strong><?=h($masked)?></strong></div>
<form method="post">
<?=csrf_field()?><input type="hidden" name="action" value="verify">
<label>Verification code<input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit code" required></label>
<button class="button" type="submit">Verify email</button>
</form>
<hr style="margin:1.5rem 0;border:0;border-top:1px solid #e2e8f0;">
<form method="post" class="otp-resend-form" data-otp-resend data-next-at="<?=h((string)$state['next_at'])?>" data-count="<?=h((string)$state['sent_count'])?>">
<?=csrf_field()?><input type="hidden" name="action" value="resend">
<p class="fineprint">Didn't receive the code?</p>
<p class="fineprint" data-otp-timer role="status" aria-live="polite"></p>
<button type="submit" class="button button-secondary" data-otp-resend-button>Resend code</button>
<p class="fineprint">Verification emails sent: <?=h((string)$state['sent_count'])?> of 3 per sending window. After the third send, there is a 1-hour cooldown.</p>
</form>
<?php else: ?>
<p>To continue verifying your account, enter the email address you used when registering.</p>
<form method="post">
<?=csrf_field()?><input type="hidden" name="action" value="recover">
<label>Registered email address<input name="recovery_email" type="email" autocomplete="email" maxlength="190" required placeholder="name@example.com"></label>
<button class="button" type="submit">Continue verification</button>
</form>
<?php endif; ?>
<p class="auth-bottom"><a href="/login.php">Back to sign in</a></p>
</section>
<script src="/assets/otp.js" defer></script>
<?php page_footer(); ?>