<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$error = '';
$values = ['type' => $_GET['type'] ?? 'JOB', 'title' => '', 'category' => '', 'locality' => '', 'work_date' => '', 'start_time' => '', 'end_time' => '', 'description' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $values = array_merge($values, $_POST);
    try {
        $values = validate_post($_POST);
        $stmt = db()->prepare("INSERT INTO posts (user_id, type, title, category, locality, work_date, start_time, end_time, description)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user['id'], $values['type'], $values['title'], $values['category'], $values['locality'],
            $values['work_date'], $values['start_time'], $values['end_time'], $values['description']]);
        flash('success', 'Your new post is OPEN and visible on the marketplace.');
        redirect('post-view.php?id=' . db()->lastInsertId());
    } catch (DomainException $e) { $error = $e->getMessage(); }
}
page_header('Create a post');
?>
<div class="form-page panel"><h1>Create a post</h1><p class="muted">Each post covers only one day and time range. Post details cannot be edited after someone requests.</p>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<form method="post"><?= csrf_field() ?>
<label>What are you posting?<select name="type" required><option value="JOB" <?= ($values['type'] ?? '') === 'JOB' ? 'selected' : '' ?>>JOB — I need a worker</option><option value="SLOT" <?= ($values['type'] ?? '') === 'SLOT' ? 'selected' : '' ?>>SLOT — I am available to work</option></select></label>
<label>Title<input name="title" maxlength="120" required placeholder="e.g. Repair kitchen faucet" value="<?= h($values['title']) ?>"></label>
<label>Category<select name="category" required><option value="">Select category</option><?php foreach (post_categories() as $cat): ?><option value="<?= h($cat) ?>" <?= ($values['category'] ?? '') === $cat ? 'selected' : '' ?>><?= h($cat) ?></option><?php endforeach ?></select></label>
<label>Locality<input name="locality" maxlength="120" required placeholder="e.g. Bacoor, Cavite" value="<?= h($values['locality']) ?>"></label>
<div class="three-cols"><label>Work date<input type="date" name="work_date" min="<?= date('Y-m-d') ?>" required value="<?= h($values['work_date']) ?>"></label>
<label>Start time<input type="time" name="start_time" required value="<?= h($values['start_time']) ?>"></label><label>End time<input type="time" name="end_time" required value="<?= h($values['end_time']) ?>"></label></div>
<label>Description<textarea name="description" rows="6" maxlength="2000" required placeholder="Describe the work, needed tools or your skills."><?= h($values['description']) ?></textarea></label>
<div class="actions"><button class="button" type="submit">Publish OPEN post</button><a class="button button-outline" href="/dashboard.php">Cancel</a></div>
</form></div>
<?php page_footer(); ?>
