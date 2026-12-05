<?php
require_once __DIR__ . '/../src/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $match = $stmt->fetch();
    if ($match && password_verify($password, $match['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$match['id'];
        flash('success', 'Welcome back!');
        redirect('dashboard.php');
    }
    $error = 'Incorrect email or password.';
}
page_header('Log in');
?>
<div class="auth panel"><h1>Welcome back</h1><p class="muted">Sign in to post, request, book, and message.</p>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<form method="post"><?= csrf_field() ?>
<label>Email address<input type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" required></label>
<button class="button" type="submit">Log in</button></form>
<p>Don't have an account? <a href="/register.php">Register here</a></p></div>
<?php page_footer(); ?>
