<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_post_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have logged out.');
redirect('index.php');
