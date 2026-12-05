<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$stmt = db()->prepare('SELECT p.*, (SELECT COUNT(*) FROM requests r WHERE r.post_id=p.id) AS request_count,
  (SELECT COUNT(*) FROM requests r WHERE r.post_id=p.id AND r.status="PENDING") AS pending_count
  FROM posts p WHERE p.user_id=? ORDER BY p.id DESC');
$stmt->execute([$user['id']]); $posts = $stmt->fetchAll();
page_header('My Posts');
?>
<div class="section-title"><div><h1>My Posts</h1><p>Manage jobs and availability you have posted.</p></div><a class="button" href="/post-create.php">Create post</a></div>
<div class="panel table-scroll"><table><thead><tr><th>Title / type</th><th>Schedule</th><th>Status</th><th>Requests</th><th>Action</th></tr></thead><tbody>
<?php foreach ($posts as $post): ?><tr><td><strong><?= h($post['title']) ?></strong><div class="muted"><?= h($post['type']) ?> · <?= h($post['category']) ?></div></td>
<td><?= h($post['work_date']) ?><br><small><?= h($post['start_time']) ?>–<?= h($post['end_time']) ?></small></td><td><?= status_tag($post['status']) ?></td>
<td><?= (int)$post['request_count'] ?> total · <?= (int)$post['pending_count'] ?> pending</td><td><a href="/post-view.php?id=<?= (int)$post['id'] ?>">Details</a> · <a href="/requests.php?post_id=<?= (int)$post['id'] ?>">Requests</a></td></tr><?php endforeach ?>
<?php if (!$posts): ?><tr><td colspan="5">No posts yet. Start by creating a JOB or SLOT.</td></tr><?php endif ?></tbody></table></div>
<?php page_footer(); ?>
