<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$stmt = db()->prepare('SELECT r.*, p.title, p.type, p.work_date, p.start_time, p.end_time, p.status AS post_status, p.id AS linked_post_id,
  b.id AS booking_id FROM requests r JOIN posts p ON p.id=r.post_id LEFT JOIN bookings b ON b.request_id=r.id
  WHERE r.requester_id=? ORDER BY r.id DESC');
$stmt->execute([$user['id']]); $requests = $stmt->fetchAll();
page_header('My Requests');
?>
<div class="section-title"><div><h1>My Requests</h1><p>Track requests you've submitted to other members' posts.</p></div><a class="button button-outline" href="/">Browse listings</a></div>
<div class="panel table-scroll"><table><thead><tr><th>Post</th><th>Schedule</th><th>Request status</th><th>Next step</th></tr></thead><tbody>
<?php foreach ($requests as $r): ?><tr><td><a href="/post-view.php?id=<?= (int)$r['linked_post_id'] ?>"><?= h($r['title']) ?></a><br><small><?= h($r['type']) ?></small></td>
<td><?= h($r['work_date']) ?> · <?= h($r['start_time']) ?>–<?= h($r['end_time']) ?></td><td><?= status_tag($r['status']) ?></td>
<td><?php if ($r['booking_id']): ?><a href="/messages.php?booking_id=<?= (int)$r['booking_id'] ?>">Open booking messages</a><?php elseif ($r['status'] === 'PENDING'): ?>Waiting for owner<?php else: ?>No booking<?php endif ?></td></tr><?php endforeach ?>
<?php if (!$requests): ?><tr><td colspan="4">You haven't submitted a request yet.</td></tr><?php endif ?></tbody></table></div>
<?php page_footer(); ?>
