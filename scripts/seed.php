<?php
/** Demo-only accounts + 50 listings for the performance requirement; do not use in production. */
if (PHP_SAPI !== 'cli') exit("CLI only.\n");
require_once dirname(__DIR__) . '/src/db.php';
date_default_timezone_set('Asia/Manila');
$pdo = db();
$demoAccounts = [
    ['Demo Client', 'client@example.test'],
    ['Demo Worker', 'worker@example.test'],
    ['Second Worker', 'worker2@example.test'],
];
foreach ($demoAccounts as [$name, $email]) {
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$name, $email, password_hash('DemoPass123!', PASSWORD_DEFAULT)]);
}
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute(['client@example.test']);
$clientId = (int)$stmt->fetchColumn();
// Seed only once; repeated runs should not create more sample data.
$stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND title LIKE 'Sample Job %'");
$stmt->execute([$clientId]);
if ((int)$stmt->fetchColumn() === 0) {
    $add = $pdo->prepare("INSERT INTO posts (user_id, type, title, category, locality, work_date, start_time, end_time, description)
        VALUES (?, 'JOB', ?, ?, ?, ?, ?, ?, ?)");
    $categories = ['Cleaning', 'Carpentry', 'Electrical', 'Plumbing', 'Painting', 'Tutoring', 'Gardening', 'Other'];
    for ($i = 1; $i <= 50; $i++) {
        $date = date('Y-m-d', strtotime('+' . (2 + ($i % 20)) . ' days'));
        $category = $categories[$i % count($categories)];
        $add->execute([$clientId, 'Sample Job ' . $i, $category, 'Bacoor, Cavite',
            $date, '09:00', '11:00', 'Academic test listing ' . $i . ' for SkillLink.']);
    }
    echo "Created 50 example JOB listings.\n";
} else echo "Sample posts already exist; no duplicate seeding.\n";
echo "LOCAL DEMO ACCOUNTS (do not deploy to the internet):\n";
echo "client@example.test / DemoPass123!\nworker@example.test / DemoPass123!\nworker2@example.test / DemoPass123!\n";
