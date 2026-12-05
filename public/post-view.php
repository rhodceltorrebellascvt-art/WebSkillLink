<?php
require_once __DIR__.'/../src/bootstrap.php';
$postId=positive_id($_GET['id']??null);$pdo=db();
$stmt=$pdo->prepare('SELECT p.*,u.name owner_name,u.locality owner_locality,u.bio owner_bio FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?');
$stmt->execute([$postId]);$post=$stmt->fetch();
if(!$post)fail('This post does not exist.',404);
$user=current_user();$uid=(int)($user['id']??0);
$owner=$uid && $uid===(int)$post['user_id'];$admin=$user && (int)$user['is_admin'];
$bookingParticipant=false;
if($uid) {
    $stmt=$pdo->prepare('SELECT 1 FROM bookings WHERE post_id=? AND (client_id=? OR worker_id=?) LIMIT 1');
    $stmt->execute([$postId,$uid,$uid]);$bookingParticipant=(bool)$stmt->fetchColumn();
}
if((int)$post['is_hidden'] && !$owner && !$admin && !$bookingParticipant)fail('This listing is unavailable.',404);
$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $user=require_login(); require_post_csrf();
    $note=trim((string)($_POST['note']??''));
    if($owner)$error='You cannot request your own post.';
    elseif($post['status']!=='OPEN'||(int)$post['is_hidden'])$error='This post is not currently accepting requests.';
    elseif(strlen($note)>300)$error='Keep your note within 300 characters.';
    else {
        try {
            $stmt=$pdo->prepare("INSERT INTO requests(post_id,requester_id,note)
                SELECT p.id,?,? FROM posts p WHERE p.id=? AND p.status='OPEN' AND p.is_hidden=0 AND p.user_id<>?");
            $stmt->execute([$user['id'],$note,$postId,$user['id']]);
            if($stmt->rowCount()!==1)throw new DomainException('The listing is no longer available.');
            flash('success','Request sent! The owner can accept or reject it.');redirect('my-requests.php');
        } catch(PDOException $e) {$error='You have already requested this post.';}
          catch(DomainException $e) {$error=$e->getMessage();}
    }
}
$already=false;$hasRequests=false;
if($user) {
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM requests WHERE post_id=? AND requester_id=?');$stmt->execute([$postId,$uid]);$already=(int)$stmt->fetchColumn()>0;
    if($owner){$stmt=$pdo->prepare('SELECT COUNT(*) FROM requests WHERE post_id=?');$stmt->execute([$postId]);$hasRequests=(int)$stmt->fetchColumn()>0;}
}
page_header('Listing details'); ?>
<div class="actions"><a href="/" class="button button-outline button-small">← Back to listings</a></div>
<article class="panel detail"><div class="card-meta"><span class="type <?=strtolower(h($post['type']))?>"><?=$post['type']==='JOB'?'Client job':'Worker availability'?></span><?=visibility_tag($post)?></div>
<h1><?=h($post['title'])?></h1><p class="muted">Posted by <strong><?=h($post['owner_name'])?></strong></p>
<?php if((int)$post['is_hidden']):?><p class="alert alert-error">This listing has been hidden by an administrator and cannot accept new requests until restored.</p><?php endif?>
<dl class="facts"><div><dt>Category</dt><dd><?=h($post['category'])?></dd></div><div><dt>Locality</dt><dd><?=h($post['locality'])?></dd></div><div><dt>Work date</dt><dd><?=h(format_work_date($post['work_date']))?></dd></div><div><dt>Time</dt><dd><?=h(format_work_time($post['start_time']))?> – <?=h(format_work_time($post['end_time']))?></dd></div></dl>
<h2>About this listing</h2><p class="preline"><?=h($post['description'])?></p>
<?php if($post['owner_bio']!==''):?><hr class="divider"><h3>About the member</h3><p class="preline"><?=h($post['owner_bio'])?></p><?php endif ?>
<?php if($error):?><div class="alert alert-error" role="alert"><?=h($error)?></div><?php endif ?>
<?php if($owner):?><div class="actions"><a class="button" href="/requests.php?post_id=<?=$postId?>">View requests</a>
<?php if($post['status']==='OPEN'&&!$hasRequests&&!(int)$post['is_hidden']):?><a class="button button-outline" href="/post-edit.php?id=<?=$postId?>">Edit post</a><?php endif?>
<?php if($post['status']==='OPEN'):?><form class="inline" method="post" action="/post-cancel.php"><?=csrf_field()?><input type="hidden" name="post_id" value="<?=$postId?>"><button class="button button-danger" type="submit">Cancel post</button></form><?php endif ?></div>
<?php elseif($post['status']==='OPEN'&&!(int)$post['is_hidden']&&$user&&!$already):?><section class="request-box"><h2><?=$post['type']==='JOB'?'Apply for this job':'Request this worker'?></h2><p class="muted">A request does not create a booking until the post owner accepts it.</p>
<form method="post"><?=csrf_field()?><label>Message to the post owner (optional, up to 300 characters)<textarea name="note" maxlength="300" rows="3" placeholder="Introduce yourself and share relevant details."></textarea></label><button class="button" type="submit">Send request →</button></form></section>
<?php elseif($already):?><p class="note">You've already requested this listing. <a href="/my-requests.php">Track it in My Requests</a>.</p>
<?php elseif(!$user&&$post['status']==='OPEN'&&!(int)$post['is_hidden']):?><p class="note"><a href="/login.php">Sign in</a> with a verified account to submit a request.</p><?php endif ?>
</article>
<?php page_footer(); ?>
