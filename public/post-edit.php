<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); $id = positive_id($_GET['id'] ?? null);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user['id']]); $post = $stmt->fetch();
if (!$post) fail('Post not found or you do not own it.', 404);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE post_id = ?');
$stmt->execute([$id]);
if ($post['status'] !== 'OPEN' || (int)$post['is_hidden'] === 1 || $stmt->fetchColumn() > 0) fail('Only OPEN posts without requests can be edited.', 403);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    try {
        $data = validate_post($_POST);
        $stmt = $pdo->prepare("UPDATE posts SET type=?, title=?, category=?, locality=?, work_date=?, start_time=?, end_time=?, description=?
          WHERE id=? AND user_id=? AND status='OPEN' AND is_hidden=0 AND NOT EXISTS (SELECT 1 FROM requests WHERE post_id=posts.id)");
        $stmt->execute([$data['type'], $data['title'], $data['category'], $data['locality'], $data['work_date'],
            $data['start_time'], $data['end_time'], $data['description'], $id, $user['id']]);
        if ($stmt->rowCount() === 0) throw new DomainException('You cannot edit a post after someone requests it.');
        flash('success', 'Your OPEN post was updated.'); redirect('post-view.php?id=' . $id);
    } catch (DomainException $e) { $error = $e->getMessage(); }
    $post = array_merge($post, $_POST);
}
page_header('Edit post');
?>
<div class="form-page panel"><h1>Edit your OPEN post</h1><p class="muted">Editing is disabled as soon as the post receives a request.</p>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<form method="post"><?= csrf_field() ?>
<label>Post type<select name="type"><option value="JOB" <?= $post['type'] === 'JOB' ? 'selected' : '' ?>>JOB — need a worker</option><option value="SLOT" <?= $post['type'] === 'SLOT' ? 'selected' : '' ?>>SLOT — available for work</option></select></label>
<label>Title<input name="title" required maxlength="120" value="<?= h($post['title']) ?>"></label>
<label>Category<select name="category" required><?php foreach (post_categories() as $cat): ?><option value="<?= h($cat) ?>" <?= $post['category'] === $cat ? 'selected' : '' ?>><?= h($cat) ?></option><?php endforeach ?></select></label>
<label>Locality<input name="locality" required maxlength="120" value="<?= h($post['locality']) ?>"></label>
<div class="three-cols"><label>Work date<input type="date" name="work_date" min="<?= date('Y-m-d') ?>" required value="<?= h($post['work_date']) ?>"></label>
<label>Start time<input type="time" name="start_time" required value="<?= h($post['start_time']) ?>"></label><label>End time<input type="time" name="end_time" required value="<?= h($post['end_time']) ?>"></label></div>
<label>Description<textarea name="description" rows="6" maxlength="2000" required><?= h($post['description']) ?></textarea></label>
<div class="actions"><button class="button" type="submit">Save changes</button><a class="button button-outline" href="/post-view.php?id=<?= $id ?>">Return to post</a></div></form></div>
<?php page_footer(); ?>
