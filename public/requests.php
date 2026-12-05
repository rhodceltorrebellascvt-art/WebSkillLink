<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); $id = positive_id($_GET['post_id'] ?? null);
$stmt = db()->prepare('SELECT * FROM posts WHERE id=? AND user_id=?'); $stmt->execute([$id, $user['id']]);
$post = $stmt->fetch(); if (!$post) fail('You cannot view requests for this post.', 403);
$stmt = db()->prepare('SELECT r.*, u.name AS applicant_name FROM requests r JOIN users u ON u.id=r.requester_id WHERE r.post_id=? ORDER BY r.id DESC');
$stmt->execute([$id]); $requests = $stmt->fetchAll();
page_header('Post requests');
?>
<div class="section-title"><div><h1>Requests for <?= h($post['title']) ?></h1><p>Post status: <?= visibility_tag($post) ?>. Accept only one pending request.</p></div><a class="button button-outline" href="/my-posts.php">My Posts</a></div>
<?php if (!$requests): ?><div class="panel empty">No requests yet. Share your OPEN listing with other users.</div><?php endif ?>
<?php foreach ($requests as $req): ?><article class="panel request-card"><div class="request-head"><div><h2><?= h($req['applicant_name']) ?></h2><small>Requested <?= h($req['created_at']) ?></small></div><?= status_tag($req['status']) ?></div>
<p class="preline"><?= $req['note'] !== '' ? h($req['note']) : 'No message included.' ?></p>
<?php if ($req['status'] === 'PENDING' && $post['status'] === 'OPEN' && !(int)$post['is_hidden']): ?><div class="actions">
<form method="post" action="/request-action.php" class="inline"><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= $id ?>"><input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>"><input type="hidden" name="action" value="accept"><button type="submit" class="button">Accept & confirm booking</button></form>
<form method="post" action="/request-action.php" class="inline"><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= $id ?>"><input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>"><input type="hidden" name="action" value="reject"><button type="submit" class="button button-outline">Reject</button></form>
</div><?php endif ?></article><?php endforeach ?>
<?php page_footer(); ?>
