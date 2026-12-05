<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$stmt = db()->prepare('SELECT b.*, p.title, p.user_id AS post_owner_id, c.name AS client_name, w.name AS worker_name
  FROM bookings b JOIN posts p ON p.id=b.post_id JOIN users c ON c.id=b.client_id JOIN users w ON w.id=b.worker_id
  WHERE b.client_id=? OR b.worker_id=? ORDER BY b.work_date DESC, b.start_time DESC');
$stmt->execute([$user['id'], $user['id']]); $bookings = $stmt->fetchAll();
page_header('My Bookings');
?>
<div class="section-title"><div><h1>My Bookings</h1><p>Confirmed work and completed history. The post owner may mark a booking completed.</p></div></div>
<?php if (!$bookings): ?><div class="panel empty">No bookings yet. Send a request or accept one on your own post.</div><?php endif ?>
<?php foreach ($bookings as $b): ?><article class="panel booking-card"><div class="request-head"><div><h2><?= h($b['title']) ?></h2><p class="muted"><?= h($b['work_date']) ?> · <?= h($b['start_time']) ?>–<?= h($b['end_time']) ?></p></div><?= status_tag($b['status']) ?></div>
<p><strong>Client:</strong> <?= h($b['client_name']) ?> &nbsp; <strong>Worker:</strong> <?= h($b['worker_name']) ?></p>
<div class="actions"><a class="button" href="/messages.php?booking_id=<?= (int)$b['id'] ?>">Messages</a>
<?php if ($b['status'] === 'CONFIRMED' && (int)$b['post_owner_id'] === (int)$user['id']): ?>
<form method="post" class="inline" action="/booking-complete.php"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="button button-outline" type="submit">Mark Completed</button></form><?php endif ?></div></article><?php endforeach ?>
<?php page_footer(); ?>
