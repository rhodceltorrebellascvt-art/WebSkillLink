<?php
function page_header(string $title): void
{
    $user=current_user();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<meta name="theme-color" content="#0c2652"><title>'.h($title).' · SkillLink</title>';
    echo '<meta name="description" content="SkillLink connects community members with local skilled workers and opportunities.">';
    echo '<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="/assets/style.css">';
    echo '<script src="/assets/app.js" defer></script></head><body>';
    echo '<header class="topbar"><div class="wrap nav"><a class="brand" aria-label="SkillLink home" href="/"><img src="/assets/skilllink-wordmark.webp" width="188" height="38" alt="SkillLink"></a>';
    echo '<button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle navigation" aria-expanded="false">☰</button>';
    echo '<nav class="nav-links" aria-label="Main navigation" data-menu><a href="/">Explore</a>';
    if ($user) {
        echo '<a href="/dashboard.php">Dashboard</a><a href="/my-posts.php">My Posts</a><a href="/my-requests.php">My Requests</a><a href="/my-bookings.php">My Bookings</a>';
        if ((int)$user['is_admin']) echo '<a href="/admin.php">Admin</a>';
        echo '<a href="/profile.php" class="nav-profile">'.h($user['name']).'</a>';
        echo '<form method="post" action="/logout.php" class="inline">'.csrf_field().'<button class="link-button" type="submit">Log out</button></form>';
    } else {
        echo '<a href="/login.php">Log in</a><a href="/register.php" class="nav-action">Get started <span aria-hidden="true">↗</span></a>';
    }
    echo '</nav></div></header><main class="wrap page-body">';
    if (isset($_SESSION['flash'])) {
        $notice=$_SESSION['flash'];unset($_SESSION['flash']);
        $kind=($notice['type']==='error')?'alert-error':'alert-success';
        echo '<div class="alert '.$kind.'" role="status">'.h($notice['message']).'</div>';
    }
}
function page_footer(): void
{
    echo '</main><footer class="site-footer"><div class="wrap footer-inner"><div><strong>Skill<span>Link</span></strong><p>Share skills. Find services. Build your community.</p></div><div class="footer-links"><a href="/">Explore</a><a href="/register.php">Join the community</a><span>Academic community marketplace</span></div></div></footer></body></html>';
}
