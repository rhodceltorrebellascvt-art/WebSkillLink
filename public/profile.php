<?php
require_once __DIR__.'/../src/bootstrap.php';
$user=require_login();$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    require_post_csrf();
    $action=(string)($_POST['action']??'');
    if($action==='profile') {
        $name=trim((string)($_POST['name']??''));$locality=trim((string)($_POST['locality']??''));
        $phone=trim((string)($_POST['phone']??''));$bio=trim((string)($_POST['bio']??''));
        if($name===''||strlen($name)>100)$error='Name must be between 1 and 100 characters.';
        elseif(strlen($locality)>120||strlen($phone)>30||strlen($bio)>500)$error='Check the field length limits.';
        else {
            db()->prepare('UPDATE users SET name=?,locality=?,phone=?,bio=? WHERE id=?')->execute([$name,$locality,$phone,$bio,$user['id']]);
            flash('success','Profile updated successfully.');redirect('profile.php');
        }
    } elseif($action==='password') {
        $current=(string)($_POST['current_password']??'');$password=(string)($_POST['password']??'');
        $stmt=db()->prepare('SELECT password_hash FROM users WHERE id=?');$stmt->execute([$user['id']]);
        $hash=$stmt->fetchColumn();
        if(!password_verify($current,(string)$hash))$error='Current password is incorrect.';
        elseif($problem=password_problem($password))$error=$problem;
        elseif(!hash_equals($password,(string)($_POST['confirm']??'')))$error='New passwords do not match.';
        else {
            db()->prepare('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?')
                ->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);
            unset($_SESSION['user_id'],$_SESSION['session_version']);
            session_regenerate_id(true);
            flash('success','Password updated. Please log in again.');redirect('login.php');
        }
    } else $error='Invalid profile operation.';
}
page_header('My profile'); ?>
<div class="section-title"><div><p class="eyebrow">ACCOUNT SETTINGS</p><h1>My profile</h1><p>Update how community members see your profile and protect your account.</p></div><a class="button button-outline" href="/dashboard.php">← Dashboard</a></div>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif?>
<div class="two-cols"><section class="panel"><h2>Personal information</h2><p class="muted">One account can act as a client and worker.</p>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="profile">
<label>Full name<input name="name" maxlength="100" required value="<?=h($_POST['name']??$user['name'])?>"></label>
<label>Verified email address<input type="email" value="<?=h($user['email'])?>" disabled><span class="field-hint">✓ Verified · Email changes are disabled to prevent account takeover.</span></label>
<label>Locality<input name="locality" maxlength="120" placeholder="e.g., Bacoor, Cavite" value="<?=h($_POST['locality']??$user['locality'])?>"></label>
<label>Contact number (optional)<input name="phone" maxlength="30" placeholder="09XX XXX XXXX" value="<?=h($_POST['phone']??$user['phone'])?>"></label>
<label>About you (optional)<textarea name="bio" maxlength="500" rows="4" placeholder="Describe your skills or what you look for."><?=h($_POST['bio']??$user['bio'])?></textarea></label>
<button type="submit" class="button">Save profile</button></form></section>
<section class="panel"><h2>Change password</h2><p class="muted">For your security, changing your password signs out other sessions.</p>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="password">
<label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
<label>New password<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
<label>Confirm new password<input type="password" name="confirm" minlength="12" maxlength="72" required autocomplete="new-password"></label>
<p class="field-hint">12–128 characters, at least 3 character types, and no common password words.</p><button type="submit" class="button button-outline">Change password</button></form>
<hr class="divider"><p class="note"><strong>Account security</strong><br>Your email is verified, passwords are hashed, and protected actions require active login sessions.</p></section></div>
<?php page_footer(); ?>
