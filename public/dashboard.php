<?php
require_once __DIR__.'/../src/bootstrap.php';
$user=require_login();$pdo=db();
$stmt=$pdo->prepare('SELECT COUNT(*) FROM posts WHERE user_id=?');$stmt->execute([$user['id']]);$posts=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare('SELECT COUNT(*) FROM requests WHERE requester_id=?');$stmt->execute([$user['id']]);$requests=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare('SELECT COUNT(*) FROM bookings WHERE client_id=? OR worker_id=?');$stmt->execute([$user['id'],$user['id']]);$bookings=(int)$stmt->fetchColumn();
page_header('My dashboard'); ?>
<section class="dashboard-intro"><div><p class="eyebrow">MY WORKSPACE</p><h1>Welcome back, <?=h(explode(' ',$user['name'])[0])?>!</h1><p class="muted">Here's your SkillLink community activity at a glance.</p></div><a class="button button-outline" href="/profile.php">Manage my profile ↗</a></section>
<div class="dashboard-cards"><a class="panel dashboard-card" href="/my-posts.php"><div><strong><?= $posts ?></strong><br><span>My Posts</span></div></a><a class="panel dashboard-card" href="/my-requests.php"><div><strong><?= $requests ?></strong><br><span>My Requests</span></div></a><a class="panel dashboard-card" href="/my-bookings.php"><div><strong><?= $bookings ?></strong><br><span>My Bookings</span></div></a></div>
<div class="section-title"><div><h2>What would you like to do?</h2><p>Create a listing to connect with people nearby.</p></div></div>
<div class="feature-grid"><article class="feature-card"><span class="feature-icon">▤</span><h3>Post a job</h3><p>Need help with a task? Set a schedule and let skilled community members apply.</p><a class="button" href="/post-create.php?type=JOB">Post a job →</a></article>
<article class="feature-card"><span class="feature-icon">✧</span><h3>Offer your availability</h3><p>Have skills and time available? Post when and where you're ready to work.</p><a class="button button-outline" href="/post-create.php?type=SLOT">Post availability →</a></article></div>
<div class="actions"><a href="/">Explore marketplace ↗</a><?php if((int)$user['is_admin']):?><a href="/admin.php">Open admin panel ↗</a><?php endif ?></div>
<?php page_footer(); ?>
