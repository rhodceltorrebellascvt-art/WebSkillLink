<?php
require_once __DIR__.'/../src/bootstrap.php';
$user=require_admin();require_post_csrf();
$id=positive_id($_POST['post_id']??null);
$action=(string)($_POST['action']??'');$reason=trim((string)($_POST['reason']??''));
try { moderate_post($id,(int)$user['id'],$action,$reason);
      flash('success',$action==='HIDE'?'Post hidden from public discovery.':'Post restored according to its existing status.'); }
catch(DomainException $e){flash('error',$e->getMessage());}
catch(Throwable $e){error_log('Moderation failure: '.get_class($e));flash('error','Moderation could not be completed.');}
redirect('admin.php');
