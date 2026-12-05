<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$pdo = db();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?'); $stmt->execute([$user['id']]); $posts = $stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM requests WHERE requester_id = ?'); $stmt->execute([$user['id']]); $requests = $stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE client_id = ? OR worker_id = ?'); $stmt->execute([$user['id'], $user['id']]); $bookings = $stmt->fetchColumn();
page_header('Dashboard');
?>
<div class="section-title"><div><p class="eyebrow">YOUR ACCOUNT</p><h1>Hello, <?= h($user['name']) ?>!</h1><p>What would you like to do today?</p></div></div>
<div class="dashboard-cards"><a class="panel dashboard-card" href="/my-posts.php"><strong><?= (int)$posts ?></strong><span>My Posts</span></a><a class="panel dashboard-card" href="/my-requests.php"><strong><?= (int)$requests ?></strong><span>My Requests</span></a><a class="panel dashboard-card" href="/my-bookings.php"><strong><?= (int)$bookings ?></strong><span>My Bookings</span></a></div>
<div class="panel"><h2>Create a new listing</h2><p>Looking for help? Post a JOB. Have free time to work? Post a SLOT.</p><div class="actions"><a class="button" href="/post-create.php?type=JOB">Post a Job</a><a class="button button-outline" href="/post-create.php?type=SLOT">Post Availability</a><a class="button button-outline" href="/">Browse opportunities</a></div></div>
<?php page_footer(); ?>
