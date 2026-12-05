<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); require_post_csrf(); $id = positive_id($_POST['booking_id'] ?? null);
$pdo = db(); $pdo->exec('BEGIN IMMEDIATE');
try {
    $stmt = $pdo->prepare('SELECT b.id, b.post_id, b.status, p.user_id AS owner_id FROM bookings b JOIN posts p ON p.id=b.post_id WHERE b.id=?');
    $stmt->execute([$id]); $booking = $stmt->fetch();
    if (!$booking || (int)$booking['owner_id'] !== (int)$user['id'] || $booking['status'] !== 'CONFIRMED') {
        throw new DomainException('Only the post owner can complete a confirmed booking.');
    }
    $pdo->prepare("UPDATE bookings SET status='COMPLETED' WHERE id=?")->execute([$id]);
    $pdo->prepare("UPDATE posts SET status='COMPLETED' WHERE id=? AND status='BOOKED'")->execute([$booking['post_id']]);
    $pdo->exec('COMMIT'); flash('success', 'The work is marked COMPLETED. Messages remain accessible.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
    flash('error', $e instanceof DomainException ? $e->getMessage() : 'Could not complete booking.');
}
redirect('my-bookings.php');
