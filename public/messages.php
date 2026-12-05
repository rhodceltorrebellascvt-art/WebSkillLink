<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login(); $id = positive_id($_GET['booking_id'] ?? null);
$pdo = db();
$stmt = $pdo->prepare('SELECT b.*, p.title FROM bookings b JOIN posts p ON p.id=b.post_id WHERE b.id=? AND (b.client_id=? OR b.worker_id=?)');
$stmt->execute([$id, $user['id'], $user['id']]); $booking = $stmt->fetch();
if (!$booking || !in_array($booking['status'], ['CONFIRMED', 'COMPLETED'], true)) fail('Messages are available only to confirmed booking participants.', 403);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $body = trim((string)($_POST['body'] ?? ''));
    $length = function_exists('mb_strlen') ? mb_strlen($body, 'UTF-8') : strlen($body);
    if ($length < 1 || $length > 500) $error = 'Message must be between 1 and 500 characters.';
    else {
        $stmt = $pdo->prepare("INSERT INTO messages (booking_id, sender_id, body)
            SELECT id, ?, ? FROM bookings WHERE id=? AND (client_id=? OR worker_id=?) AND status IN ('CONFIRMED','COMPLETED')");
        try {
            $stmt->execute([$user['id'], $body, $id, $user['id'], $user['id']]);
            if ($stmt->rowCount() !== 1) throw new DomainException('You cannot send to this booking.');
            redirect('messages.php?booking_id=' . $id);
        } catch (PDOException $e) { $error = 'Could not save message. Keep it within 500 characters.'; }
          catch (DomainException $e) { $error = $e->getMessage(); }
    }
}
$stmt = $pdo->prepare('SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.booking_id=? ORDER BY m.id ASC');
$stmt->execute([$id]); $messages = $stmt->fetchAll();
page_header('Booking messages');
?>
<div class="section-title"><div><h1>Booking messages</h1><p><?= h($booking['title']) ?> · <?= h($booking['work_date']) ?> · <?= status_tag($booking['status']) ?></p></div><a class="button button-outline" href="/my-bookings.php">Back to bookings</a></div>
<div class="panel"><p class="muted">Text-only messages. To see new messages from the other participant, <a href="/messages.php?booking_id=<?= $id ?>">refresh this page</a>.</p>
<div class="conversation" aria-label="Booking messages">
<?php if (!$messages): ?><p class="muted">No messages yet. Start the conversation.</p><?php endif ?>
<?php foreach ($messages as $m): ?><div class="bubble <?= (int)$m['sender_id'] === (int)$user['id'] ? 'mine' : 'theirs' ?>"><strong><?= h($m['sender_name']) ?></strong><p class="preline"><?= h($m['body']) ?></p><small><?= h($m['created_at']) ?></small></div><?php endforeach ?>
</div>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif ?>
<form method="post"><?= csrf_field() ?><label>Your message<textarea name="body" maxlength="500" rows="3" required placeholder="Clarify the work details (max 500 characters)"></textarea></label>
<div class="actions"><button class="button" type="submit">Send message</button><a class="button button-outline" href="/messages.php?booking_id=<?= $id ?>">Refresh</a></div></form></div>
<?php page_footer(); ?>
