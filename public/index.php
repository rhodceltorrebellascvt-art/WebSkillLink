<?php
require_once __DIR__ . '/../src/bootstrap.php';
$type = trim((string)($_GET['type'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$where = ["p.status = 'OPEN'"];
$args = [];
if (in_array($type, ['JOB', 'SLOT'], true)) {
    $where[] = 'p.type = ?'; $args[] = $type;
} else $type = '';
if (in_array($category, post_categories(), true)) {
    $where[] = 'p.category = ?'; $args[] = $category;
} else $category = '';
$stmt = db()->prepare('SELECT p.*, u.name AS owner_name FROM posts p JOIN users u ON u.id = p.user_id WHERE '
    . implode(' AND ', $where) . ' ORDER BY p.work_date ASC, p.start_time ASC, p.id DESC');
$stmt->execute($args);
$posts = $stmt->fetchAll();
page_header('Browse opportunities');
?>
<section class="hero"><div><p class="eyebrow">LOCAL SKILLS. REAL CONNECTIONS.</p><h1>Find skilled help or offer your time.</h1><p>Browse community jobs and worker availability. Make a request, confirm one booking, and message safely after acceptance.</p></div>
<div class="hero-actions"><a class="button" href="/post-create.php?type=JOB">Post a Job</a><a class="button button-light" href="/post-create.php?type=SLOT">Post Availability</a></div></section>
<section class="section-title"><div><h2>Open listings</h2><p>Only OPEN posts appear here.</p></div><span class="count"><?= count($posts) ?> listing(s)</span></section>
<form method="get" class="panel filters">
<label>Post type<select name="type"><option value="">All types</option><option value="JOB" <?= $type === 'JOB' ? 'selected' : '' ?>>Jobs</option><option value="SLOT" <?= $type === 'SLOT' ? 'selected' : '' ?>>Worker availability</option></select></label>
<label>Category<select name="category"><option value="">All categories</option><?php foreach (post_categories() as $cat): ?><option value="<?= h($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= h($cat) ?></option><?php endforeach ?></select></label>
<button type="submit" class="button">Apply filters</button><a href="/" class="button button-outline">Reset</a>
</form>
<?php if (!$posts): ?><div class="panel empty">No open listings match your filters. Try another category or create your own post.</div><?php else: ?>
<div class="cards"><?php foreach ($posts as $post): ?><article class="panel card">
<div class="card-meta"><span class="type <?= strtolower(h($post['type'])) ?>"><?= $post['type'] === 'JOB' ? 'Job request' : 'Worker available' ?></span><span><?= h($post['category']) ?></span></div>
<h3><a href="/post-view.php?id=<?= (int)$post['id'] ?>"><?= h($post['title']) ?></a></h3>
<p class="muted"><?= h($post['locality']) ?> · <?= h($post['work_date']) ?> · <?= h(substr($post['start_time'], 0, 5)) ?>–<?= h(substr($post['end_time'], 0, 5)) ?></p>
<p><?= h(strlen($post['description']) > 125 ? substr($post['description'], 0, 125) . '…' : $post['description']) ?></p>
<div class="card-bottom"><small>Posted by <?= h($post['owner_name']) ?></small><a href="/post-view.php?id=<?= (int)$post['id'] ?>">View details →</a></div>
</article><?php endforeach ?></div><?php endif ?>
<?php page_footer(); ?>
