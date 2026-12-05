<?php
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf_token(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page and try again.');
    }
}

function positive_id($raw): int
{
    $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(400);
        exit('Invalid record ID.');
    }
    return (int)$id;
}

function fail(string $message, int $code = 400): never
{
    http_response_code($code);
    page_header('Unable to continue');
    echo '<div class="panel"><h1>Unable to continue</h1><p>' . h($message) . '</p><p><a href="/">Return to listings</a></p></div>';
    page_footer();
    exit;
}

function post_categories(): array
{
    return ['Cleaning', 'Carpentry', 'Electrical', 'Plumbing', 'Painting', 'Tutoring', 'Gardening', 'Other'];
}

function validate_post(array $input): array
{
    $values = [];
    foreach (['type', 'title', 'category', 'locality', 'work_date', 'start_time', 'end_time', 'description'] as $key) {
        $values[$key] = trim((string)($input[$key] ?? ''));
    }
    if (!in_array($values['type'], ['JOB', 'SLOT'], true)) {
        throw new DomainException('Choose Post a Job or Post Availability.');
    }
    if ($values['title'] === '' || strlen($values['title']) > 120 || $values['locality'] === '' || strlen($values['locality']) > 120) {
        throw new DomainException('Enter a title and locality (up to 120 characters each).');
    }
    if (!in_array($values['category'], post_categories(), true)) {
        throw new DomainException('Choose a valid category.');
    }
    if ($values['description'] === '' || strlen($values['description']) > 2000) {
        throw new DomainException('Enter a description (up to 2,000 characters).');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['work_date']);
    if (!$date || $date->format('Y-m-d') !== $values['work_date'] || $values['work_date'] < date('Y-m-d')) {
        throw new DomainException('Choose today or a future work date.');
    }
    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $values['start_time']) ||
        !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $values['end_time']) ||
        $values['start_time'] >= $values['end_time']) {
        throw new DomainException('Choose valid start and end times; the end must be later.');
    }
    return $values;
}

function status_tag(string $status): string
{
    $class = in_array($status, ['CONFIRMED', 'ACCEPTED', 'COMPLETED'], true) ? 'ok' :
        (in_array($status, ['REJECTED', 'CANCELLED'], true) ? 'muted' : 'pending');
    return '<span class="status ' . $class . '">' . h($status) . '</span>';
}
