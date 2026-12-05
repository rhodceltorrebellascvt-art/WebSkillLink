<?php
function moderate_post(int $id, int $adminId, string $action, string $reason): void
{
    if (!in_array($action,['HIDE','RESTORE'],true)) throw new DomainException('Invalid moderation action.');
    if (strlen($reason)<5 || strlen($reason)>500) throw new DomainException('Enter a reason between 5 and 500 characters.');
    $pdo=db(); $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt=$pdo->prepare('SELECT is_hidden FROM posts WHERE id=?'); $stmt->execute([$id]);
        $post=$stmt->fetch();
        if (!$post) throw new DomainException('Post not found.');
        $target=$action==='HIDE'?1:0;
        if ((int)$post['is_hidden']===$target) throw new DomainException('This listing is already in the selected state.');
        $pdo->prepare('UPDATE posts SET is_hidden=? WHERE id=?')->execute([$target,$id]);
        $pdo->prepare('INSERT INTO moderation_logs(admin_id,post_id,action,reason) VALUES(?,?,?,?)')
            ->execute([$adminId,$id,$action,$reason]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) { if($pdo->inTransaction()) $pdo->exec('ROLLBACK'); throw $e; }
}
