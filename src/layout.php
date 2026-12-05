<?php
function page_header(string $title): void
{
    $user = current_user();
    $full = h($title) . ' | SkillLink';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . $full . '</title><link rel="stylesheet" href="/assets/style.css"></head><body>';
    echo '<header class="topbar"><div class="wrap nav"><a class="brand" href="/">Skill<span>Link</span></a>';
    echo '<nav aria-label="Main navigation"><a href="/">Browse</a>';
    if ($user) {
        echo '<a href="/dashboard.php">Dashboard</a><a href="/my-posts.php">My Posts</a><a href="/my-requests.php">My Requests</a><a href="/my-bookings.php">My Bookings</a>';
        if ((int)$user['is_admin']) echo '<a href="/admin.php">Admin</a>';
        echo '<form method="post" action="/logout.php" class="inline">' . csrf_field() . '<button class="link-button" type="submit">Log out</button></form>';
    } else {
        echo '<a href="/login.php">Log in</a><a class="nav-action" href="/register.php">Create account</a>';
    }
    echo '</nav></div></header><main class="wrap">';
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . ($flash['type'] === 'error' ? 'alert-error' : 'alert-success') . '" role="status">' . h($flash['message']) . '</div>';
    }
}

function page_footer(): void
{
    echo '</main><footer><div class="wrap">SkillLink · Academic prototype · Localhost only</div></footer></body></html>';
}
