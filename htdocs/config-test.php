<?php
require_once __DIR__ . '/src/config.php';

header('Content-Type: text/plain; charset=utf-8');

$checks = [
    'Production mode' => is_production(),
    'Website URL' => app_url() === 'https://skilllink.great-site.net/',
    'SMTP host configured' => config('SMTP_HOST') !== '',
    'SMTP username configured' => config('SMTP_USER') !== '',
    'SMTP password configured' => config('SMTP_PASS') !== '',
];

foreach ($checks as $label => $passed) {
    echo $label . ': ' . ($passed ? 'OK' : 'MISSING') . PHP_EOL;
}
