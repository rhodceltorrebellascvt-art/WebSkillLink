<?php
require_once __DIR__ . '/../src/bootstrap.php';
$postId = positive_id($_GET['id'] ?? null);
$pdo = db();
$stmt = $pdo->prepare('SELECT p.*, u.name AS owner_name FROM posts p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();
if (!$post) fail('This post does not exist.', 404);
$user = current_user();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login(); require_post_csrf();
    $note = trim((string)($_POST['note'] ?? ''));
    if ((int)$post['user_id'] === (int)$user['id']) $error = 'You cannot request your own post.';
    elseif ($post['status'] !== 'OPEN') $error = 'This post is no longer open.';
    elseif (strlen($note) > 300) $error = 'Keep your note within 300 characters.';
    else {
        try {
            $stmt = $pdo->prepare("INSERT INTO requests (post_id, requester_id, note) SELECT id, ?, ? FROM posts WHERE id = ? AND status = 'OPEN' AND user_id <> ?");
            $stmt->execute([$user['id'], $note, $postId, $user['id']]);
            if ($stmt->rowCount() !== 1) throw new DomainException('This post is not available anymore.');
            flash('success', 'Your request was sent. Its status is PENDING until the owner responds.');
            redirect('my-requests.php');
        } catch (PDOException $e) { $error = 'You have already requested this post.'; }
          catch (DomainException $e) { $error = $e->getMessage(); }
    }
}
$already = false; $hasRequests = false;
if ($user) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE post_id = ? AND requester_id = ?');
    $stmt->execute([$postId, $user['id']]); $already = $stmt->fetchColumn() > 0;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE post_id = ?');
    $stmt->execute([$postId]); $hasRequests = $stmt->fetchColumn() > 0;
}
page_header('Post details');
?>
<div class="panel detail"><div class="card-meta"><span class="type <?= strtolower(h($post['type'])) ?>"><?= $post['type'] === 'JOB' ? 'Client job' : 'Worker availability' ?></span><?= status_tag($post['status']) ?></div>
<h1><?= h($post['title']) ?></h1><p class="muted">Posted by <?= h($post['owner_name']) ?></p>
<dl class="facts"><div><dt>Category</dt><dd><?= h($post['category']) ?></dd></div><div><dt>Locality</dt><dd><?= h($post['locality']) ?></dd></div>
<div><dt>Date</dt><dd><?= h($post['work_date']) ?></dd></div><div><dt>Time</dt><dd><?= h($post['start_time']) ?>–<?= h($post['end_time']) ?></dd></div></dl>
<h2>Details</h2><p class="preline"><?= h($post['description']) ?></p>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<?php if ($user && (int)$user['id'] === (int)$post['user_id']): ?>
<div class="actions"><a class="button" href="/requests.php?post_id=<?= $postId ?>">View requests</a>
<?php if ($post['status'] === 'OPEN' && !$hasRequests): ?><a class="button button-outline" href="/post-edit.php?id=<?= $postId ?>">Edit post</a><?php endif ?>
<?php if ($post['status'] === 'OPEN'): ?><form class="inline" method="post" action="/post-cancel.php"><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= $postId ?>"><button class="button button-danger" type="submit">Cancel post</button></form><?php endif ?></div>
<?php elseif ($post['status'] === 'OPEN' && $user && !$already): ?>
<div class="request-box"><h2><?= $post['type'] === 'JOB' ? 'Apply for this job' : 'Request this worker' ?></h2>
<form method="post"><?= csrf_field() ?><label>Optional note (max 300 characters)<textarea name="note" maxlength="300" rows="3" placeholder="Write a short introduction or request details."></textarea></label><button class="button" type="submit">Send request</button></form></div>
<?php elseif ($already): ?><p class="alert">You have already requested this post. <a href="/my-requests.php">See My Requests</a>.</p>
<?php elseif (!$user && $post['status'] === 'OPEN'): ?><p><a href="/login.php">Log in</a> to apply or request this listing.</p><?php endif ?>
</div>
<?php page_footer(); ?>
