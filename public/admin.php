<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_admin(); $pdo = db();
$counts = [
    'Users' => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Posts' => $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
    'Bookings' => $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
];
$users = $pdo->query('SELECT id, name, email, is_admin, created_at FROM users ORDER BY id DESC LIMIT 50')->fetchAll();
$posts = $pdo->query('SELECT id, type, title, status FROM posts ORDER BY id DESC LIMIT 50')->fetchAll();
$bookings = $pdo->query('SELECT id, post_id, client_id, worker_id, status FROM bookings ORDER BY id DESC LIMIT 50')->fetchAll();
page_header('Admin overview');
?>
<div class="section-title"><div><h1>Admin overview</h1><p>Read-only academic dashboard; latest 50 records per table.</p></div></div>
<div class="dashboard-cards"><?php foreach ($counts as $label => $value): ?><div class="panel dashboard-card"><strong><?= (int)$value ?></strong><span><?= h($label) ?></span></div><?php endforeach ?></div>
<div class="panel table-scroll"><h2>Users</h2><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td><?= (int)$u['id'] ?></td><td><?= h($u['name']) ?></td><td><?= h($u['email']) ?></td><td><?= (int)$u['is_admin'] ? 'Admin' : 'Member' ?></td></tr><?php endforeach ?></tbody></table></div>
<div class="panel table-scroll"><h2>Posts</h2><table><thead><tr><th>ID</th><th>Type</th><th>Title</th><th>Status</th></tr></thead><tbody>
<?php foreach ($posts as $p): ?><tr><td><?= (int)$p['id'] ?></td><td><?= h($p['type']) ?></td><td><?= h($p['title']) ?></td><td><?= status_tag($p['status']) ?></td></tr><?php endforeach ?></tbody></table></div>
<div class="panel table-scroll"><h2>Bookings</h2><table><thead><tr><th>ID</th><th>Post</th><th>Client ID</th><th>Worker ID</th><th>Status</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?><tr><td><?= (int)$b['id'] ?></td><td><?= (int)$b['post_id'] ?></td><td><?= (int)$b['client_id'] ?></td><td><?= (int)$b['worker_id'] ?></td><td><?= status_tag($b['status']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?php page_footer(); ?>
