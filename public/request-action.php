<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); require_post_csrf();
$postId = positive_id($_POST['post_id'] ?? null);
$requestId = positive_id($_POST['request_id'] ?? null);
$action = (string)($_POST['action'] ?? '');
try {
    if ($action === 'accept') {
        accept_request($postId, $requestId, (int)$user['id']);
        flash('success', 'Booking CONFIRMED. Other pending requests were rejected and messages are now enabled.');
    } elseif ($action === 'reject') {
        $stmt = db()->prepare("UPDATE requests SET status='REJECTED' WHERE id=? AND post_id=? AND status='PENDING'
            AND EXISTS (SELECT 1 FROM posts WHERE id=? AND user_id=? AND status='OPEN' AND is_hidden=0)");
        $stmt->execute([$requestId, $postId, $postId, $user['id']]);
        if ($stmt->rowCount() !== 1) throw new DomainException('This request cannot be rejected now.');
        flash('success', 'The request was rejected. The post remains OPEN.');
    } else throw new DomainException('Invalid action.');
} catch (DomainException $e) { flash('error', $e->getMessage()); }
  catch (PDOException $e) { flash('error', 'The booking could not be saved. Check if it was already accepted.'); }
redirect('requests.php?post_id=' . $postId);
