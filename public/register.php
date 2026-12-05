<?php
require_once __DIR__ . '/../src/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    if ($name === '' || strlen($name) > 100) $error = 'Enter a name of up to 100 characters.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid email address.';
    elseif (strlen($password) < 8) $error = 'Password must contain at least 8 characters.';
    elseif ($password !== $confirm) $error = 'Passwords do not match.';
    else {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            flash('success', 'Your SkillLink account is ready!');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            // Do not reveal SQL errors or whether the conflict comes from a constraint.
            $error = 'This email may already be registered. Try logging in instead.';
        }
    }
}
page_header('Create account');
?>
<div class="auth panel"><h1>Create your account</h1><p class="muted">A single account can post jobs and offer skilled services.</p>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<form method="post"><?= csrf_field() ?>
<label>Full name<input name="name" maxlength="100" required value="<?= h($_POST['name'] ?? '') ?>"></label>
<label>Email address<input name="email" type="email" maxlength="190" required value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Password (8+ characters)<input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
<label>Confirm password<input name="confirm" type="password" minlength="8" required autocomplete="new-password"></label>
<button class="button" type="submit">Register</button>
</form><p>Already a member? <a href="/login.php">Log in</a></p></div>
<?php page_footer(); ?>
