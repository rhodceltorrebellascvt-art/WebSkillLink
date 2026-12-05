<?php
require_once __DIR__.'/../src/bootstrap.php';
$type=trim((string)($_GET['type']??''));
$category=trim((string)($_GET['category']??''));
$q=trim((string)($_GET['q']??''));
$page=max(1,min(10000,(int)($_GET['page']??1)));
$where=["p.status='OPEN'",'p.is_hidden=0','u.email_verified_at IS NOT NULL'];$args=[];
if(in_array($type,['JOB','SLOT'],true)){$where[]='p.type=?';$args[]=$type;}else$type='';
if(in_array($category,post_categories(),true)){$where[]='p.category=?';$args[]=$category;}else$category='';
if(strlen($q)>100)$q=substr($q,0,100);
if($q!==''){$where[]="(p.title LIKE ? ESCAPE '\\' OR p.description LIKE ? ESCAPE '\\' OR p.locality LIKE ? ESCAPE '\\')";
    $needle='%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$q).'%';$args[]=$needle;$args[]=$needle;$args[]=$needle;}
$base=' FROM posts p JOIN users u ON u.id=p.user_id WHERE '.implode(' AND ',$where);
$stmt=db()->prepare('SELECT COUNT(*)'.$base);$stmt->execute($args);$total=(int)$stmt->fetchColumn();
$perPage=18;$totalPages=max(1,(int)ceil($total/$perPage));$page=min($page,$totalPages);
$stmt=db()->prepare('SELECT p.*,u.name AS owner_name'.$base.' ORDER BY p.work_date ASC,p.start_time ASC,p.id DESC LIMIT ? OFFSET ?');
$pos=1;foreach($args as $v)$stmt->bindValue($pos++,$v,PDO::PARAM_STR);
$stmt->bindValue($pos++,$perPage,PDO::PARAM_INT);$stmt->bindValue($pos,($page-1)*$perPage,PDO::PARAM_INT);
$stmt->execute();$posts=$stmt->fetchAll();
$qs=['q'=>$q,'type'=>$type,'category'=>$category];
page_header('Explore opportunities'); ?>
<section class="hero"><div><p class="eyebrow">SHARE SKILLS · FIND SERVICES</p><h1>Great communities are built on connections.</h1><p>Discover local services, find skilled workers, or share what you do best. Connect through organized requests and confirmed bookings.</p>
<div class="hero-actions"><a class="button button-light" href="/post-create.php?type=JOB">Find skilled help →</a><a class="button button-outline" href="/post-create.php?type=SLOT">Offer your skills</a></div>
<div class="trust-strip"><span>Community-focused</span><span>Verified accounts</span><span>Easy booking</span></div></div>
<div class="hero-visual"><img src="/assets/skilllink-logo.webp" alt="SkillLink – Share Skills. Find Services. Build Your Community."><div class="visual-caption">Your community, one skill away.</div></div></section>
<section class="section-title"><div><p class="eyebrow">DISCOVER OPPORTUNITIES</p><h2>Explore open listings</h2><p>Find a match using post type, category, or keywords.</p></div><span class="count"><?= $total ?> open listing<?= $total===1?'':'s' ?></span></section>
<form method="get" action="/" class="panel filters" role="search">
<label>Search opportunities<input name="q" type="search" maxlength="100" placeholder="Title, skill, or locality" value="<?=h($q)?>"></label>
<label>Post type<select name="type"><option value="">All types</option><option value="JOB" <?= $type==='JOB'?'selected':''?>>Client jobs</option><option value="SLOT" <?= $type==='SLOT'?'selected':''?>>Worker availability</option></select></label>
<label>Category<select name="category"><option value="">All categories</option><?php foreach(post_categories() as $cat):?><option value="<?=h($cat)?>" <?= $category===$cat?'selected':''?>><?=h($cat)?></option><?php endforeach ?></select></label>
<button class="button" type="submit">Search listings</button><a class="button button-outline" href="/">Reset</a>
</form>
<?php if(!$posts):?><section class="panel empty"><span class="empty-icon">◇</span><h3>No listings found yet</h3><p>Try a different search, or become the first to post an opportunity.</p><a class="button" href="/post-create.php">Create a listing</a></section>
<?php else:?><div class="cards"><?php foreach($posts as $post):?><article class="panel card">
<div class="card-meta"><span class="type <?=strtolower(h($post['type']))?>"><?= $post['type']==='JOB'?'Looking for worker':'Worker available' ?></span><span><?=h($post['category'])?></span></div>
<h3><a href="/post-view.php?id=<?=(int)$post['id']?>"><?=h($post['title'])?></a></h3>
<p class="muted">⌖ <?=h($post['locality'])?><br>◷ <?=h(format_work_date($post['work_date']))?> · <?=h(format_work_time($post['start_time']))?></p>
<p><?=h(strlen($post['description'])>130?substr($post['description'],0,130).'…':$post['description'])?></p>
<div class="card-bottom"><small>By <?=h($post['owner_name'])?></small><a href="/post-view.php?id=<?=(int)$post['id']?>">View details ↗</a></div>
</article><?php endforeach ?></div>
<?php if($totalPages>1):?><nav class="actions" aria-label="Page navigation">
<?php if($page>1):?><a class="button button-outline" href="/?<?=h(http_build_query($qs+['page'=>$page-1]))?>">← Previous</a><?php endif?><span class="count">Page <?= $page ?> of <?= $totalPages ?></span><?php if($page<$totalPages):?><a class="button button-outline" href="/?<?=h(http_build_query($qs+['page'=>$page+1]))?>">Next →</a><?php endif ?></nav><?php endif ?>
<?php endif ?>
<?php page_footer(); ?>
