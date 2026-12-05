<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); require_post_csrf();
$id = positive_id($_POST['post_id'] ?? null);
$pdo = db(); $pdo->exec('BEGIN IMMEDIATE');
try {
    $stmt = $pdo->prepare("UPDATE posts SET status='CANCELLED' WHERE id=? AND user_id=? AND status='OPEN'");
    $stmt->execute([$id, $user['id']]);
    if ($stmt->rowCount() !== 1) throw new DomainException('Only your OPEN posts can be cancelled.');
    $pdo->prepare("UPDATE requests SET status='REJECTED' WHERE post_id=? AND status='PENDING'")->execute([$id]);
    $pdo->exec('COMMIT');
    flash('success', 'The OPEN post was cancelled. Pending requests were rejected.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
    flash('error', $e instanceof DomainException ? $e->getMessage() : 'Could not cancel the post.');
}
redirect('my-posts.php');
