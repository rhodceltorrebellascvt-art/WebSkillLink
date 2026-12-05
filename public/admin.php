<?php
require_once __DIR__.'/../src/bootstrap.php';
require_admin();$pdo=db();
$counts=['Members'=>(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Listings'=>(int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
    'Bookings'=>(int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn()];
$users=$pdo->query('SELECT id,name,email,is_admin,email_verified_at,created_at FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
$posts=$pdo->query('SELECT p.id,p.title,p.type,p.status,p.is_hidden,u.name AS owner_name FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT 100')->fetchAll();
$bookings=$pdo->query('SELECT b.id,b.status,b.work_date,p.title,c.name client_name,w.name worker_name FROM bookings b JOIN posts p ON p.id=b.post_id JOIN users c ON c.id=b.client_id JOIN users w ON w.id=b.worker_id ORDER BY b.id DESC LIMIT 100')->fetchAll();
$logs=$pdo->query('SELECT m.*,u.name admin_name,p.title post_title FROM moderation_logs m JOIN users u ON u.id=m.admin_id JOIN posts p ON p.id=m.post_id ORDER BY m.id DESC LIMIT 25')->fetchAll();
page_header('Administration'); ?>
<div class="section-title"><div><p class="eyebrow">MANAGEMENT CONSOLE</p><h1>Admin overview</h1><p>Manage visibility and review community activity.</p></div><span class="status ok">Administrator</span></div>
<div class="dashboard-cards"><?php foreach($counts as $label=>$value):?><div class="panel dashboard-card"><div><strong><?= $value ?></strong><br><span><?=h($label)?></span></div></div><?php endforeach ?></div>
<section class="panel admin-section"><h2>Post moderation</h2><p class="muted">Hide inappropriate listings from public discovery without deleting history or confirmed bookings. Restoring a post does not reopen a completed or cancelled booking.</p>
<?php if(!$posts):?><p class="muted">No posts have been created.</p><?php endif ?>
<div class="admin-listing"><?php foreach($posts as $post):?><article class="panel <?= $post['is_hidden']?'hidden-listing':'' ?>">
<div class="request-head"><div><h3><a href="/post-view.php?id=<?=(int)$post['id']?>"><?=h($post['title'])?></a></h3><small>#<?= (int)$post['id'] ?> · <?=h($post['type'])?> · <?=h($post['owner_name'])?></small></div>
<div><?=status_tag($post['status'])?> <?= $post['is_hidden']?'<span class="status danger">Hidden</span>':'<span class="status ok">Visible</span>'?></div></div>
<div class="admin-actions"><form method="post" action="/admin-moderate.php"><?=csrf_field()?><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><input type="hidden" name="action" value="<?=$post['is_hidden']?'RESTORE':'HIDE'?>">
<label>Moderation reason<input type="text" name="reason" maxlength="500" minlength="5" required placeholder="Reason for this action"></label>
<button type="submit" class="button button-small <?=$post['is_hidden']?'button-outline':'button-danger'?>"><?=$post['is_hidden']?'Restore post':'Hide post'?></button></form></div></article><?php endforeach ?></div></section>
<div class="panel table-scroll"><h2>Recent users</h2><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Verified</th></tr></thead><tbody><?php foreach($users as $row):?><tr><td><?=h($row['name'])?></td><td><?=h($row['email'])?></td><td><?=(int)$row['is_admin']?'Admin':'Member'?></td><td><?=$row['email_verified_at']?'Yes':'Pending'?></td></tr><?php endforeach?></tbody></table></div>
<div class="panel table-scroll"><h2>Recent bookings</h2><table><thead><tr><th>Service</th><th>Date</th><th>Client</th><th>Worker</th><th>Status</th></tr></thead><tbody><?php foreach($bookings as $row):?><tr><td><?=h($row['title'])?></td><td><?=h($row['work_date'])?></td><td><?=h($row['client_name'])?></td><td><?=h($row['worker_name'])?></td><td><?=status_tag($row['status'])?></td></tr><?php endforeach ?></tbody></table></div>
<div class="panel table-scroll"><h2>Moderation history</h2><table><thead><tr><th>Post</th><th>Action</th><th>Reason</th><th>Administrator</th><th>Date</th></tr></thead><tbody>
<?php foreach($logs as $l):?><tr><td><?=h($l['post_title'])?></td><td><?=h($l['action'])?></td><td><?=h($l['reason'])?></td><td><?=h($l['admin_name'])?></td><td><?=h($l['created_at'])?></td></tr><?php endforeach ?>
<?php if(!$logs):?><tr><td colspan="5">No moderation actions yet.</td></tr><?php endif ?></tbody></table></div>
<?php page_footer(); ?>
