<?php
require_once __DIR__.'/../src/bootstrap.php';
header('Cache-Control: no-store, private');
$token=(string)($_GET['token']??'');
$valid=false;
if($token!=='') {
    try { $valid=(bool)consume_email_token($token,'verify'); }
    catch(Throwable $e) { error_log('SkillLink verify failure: '.get_class($e)); }
}
page_header('Email verification'); ?>
<section class="panel state-card"><div class="state-icon"><?= $valid?'✓':'!' ?></div>
<?php if($valid):?><h1>Email verified!</h1><p>Your email address has been confirmed. Your SkillLink account is ready to use.</p><a class="button" href="/login.php">Continue to sign in</a>
<?php else: ?><h1>Link expired or invalid</h1><p>This link has already been used, has expired, or is not valid. Request a new verification email.</p><a class="button" href="/verification-pending.php">Request another link</a><?php endif ?></section>
<?php page_footer(); ?>
