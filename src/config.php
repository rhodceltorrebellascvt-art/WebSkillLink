<?php
/** Application configuration; secrets belong in the untracked project-root .env. */
function configuration(): array
{
    static $values;
    if ($values !== null) return $values;
    $values = [];
    $path = dirname(__DIR__) . '/.env';
    if (is_file($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2 || !preg_match('/^[A-Z][A-Z0-9_]*$/', trim($parts[0]))) continue;
            $values[trim($parts[0])] = trim(trim($parts[1]), " \t\n\r\0\x0B\"'");
        }
    }
    return $values;
}
function config(string $key, string $fallback = ''): string
{
    $environment = getenv($key);
    if ($environment !== false) return (string)$environment;
    return configuration()[$key] ?? $fallback;
}
function is_production(): bool { return config('APP_ENV','local') === 'production'; }
function app_url(string $path = ''): string
{
    return rtrim(config('APP_URL','http://localhost:8000'), '/') . '/' . ltrim($path, '/');
}
