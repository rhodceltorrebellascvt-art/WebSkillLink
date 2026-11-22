<?php
/**
 * The booking engine is the critical race-protection rule in SkillLink.
 * BEGIN IMMEDIATE serializes competing writers in SQLite before validation.
 */
function accept_request(int $postId, int $requestId, int $ownerId): void
{
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->execute([$postId]);
        $post = $stmt->fetch();
        if (!$post || (int)$post['user_id'] !== $ownerId || ($post['status'] !== 'OPEN' || (int)$post['is_hidden'] === 1)) {
            throw new DomainException('This post is no longer open, or you are not its owner.');
        }

        $stmt = $pdo->prepare('SELECT * FROM requests WHERE id = ? AND post_id = ?');
        $stmt->execute([$requestId, $postId]);
        $request = $stmt->fetch();
        if (!$request || $request['status'] !== 'PENDING' || (int)$request['requester_id'] === $ownerId) {
            throw new DomainException('The selected request is not pending.');
        }

        // JOB: owner = client, applicant = worker. SLOT: owner = worker, requester = client.
        $workerId = $post['type'] === 'JOB' ? (int)$request['requester_id'] : $ownerId;
        $clientId = $post['type'] === 'JOB' ? $ownerId : (int)$request['requester_id'];

        $overlap = $pdo->prepare("SELECT 1 FROM bookings
            WHERE worker_id = :worker AND work_date = :work_date AND status = 'CONFIRMED'
              AND start_time < :new_end AND end_time > :new_start LIMIT 1");
        $overlap->execute([
            ':worker' => $workerId, ':work_date' => $post['work_date'],
            ':new_start' => $post['start_time'], ':new_end' => $post['end_time'],
        ]);
        if ($overlap->fetchColumn()) {
            throw new DomainException('This worker already has a confirmed booking at that date and time. Choose another applicant or time.');
        }

        $stmt = $pdo->prepare('INSERT INTO bookings (post_id, request_id, client_id, worker_id, work_date, start_time, end_time)
                               VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$postId, $requestId, $clientId, $workerId,
            $post['work_date'], $post['start_time'], $post['end_time']]);
        $pdo->prepare("UPDATE requests SET status = 'ACCEPTED' WHERE id = ?")->execute([$requestId]);
        $pdo->prepare("UPDATE requests SET status = 'REJECTED' WHERE post_id = ? AND id <> ? AND status = 'PENDING'")
            ->execute([$postId, $requestId]);
        $pdo->prepare("UPDATE posts SET status = 'BOOKED' WHERE id = ?")->execute([$postId]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        throw $e;
    }
}
