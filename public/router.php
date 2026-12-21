<?php

declare(strict_types=1);

/**
 * RG Boosting — router for the PHP built-in development server.
 *
 * Start with:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 *
 * Serves existing static files and PHP entry points directly under public/.
 * Unknown paths return a clean 404. Private application folders (app/,
 * database/, .env) live outside the public document root and are unreachable.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';

// Reject null bytes and directory traversal attempts.
if (str_contains($path, "\0") || str_contains($path, '..')) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Bad Request';
    return true;
}

// Block hidden files and sensitive extensions even if placed in public/.
if (preg_match('#(^|/)\.#', $path) || preg_match('/\.(sql|log|ini|env|bak)$/i', $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    return true;
}

// Never expose the router script itself.
if ($path === '/router.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    return true;
}

$publicRoot = __DIR__;
$candidate = $publicRoot . $path;

if ($path === '/') {
    $candidate = $publicRoot . '/index.php';
}

if (is_file($candidate)) {
    return false; // Let the built-in server handle PHP/static files normally.
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo '404 Not Found';
return true;
