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
 * database/, logs/, rgboosting-auth/, .env, *.md) are blocked.
 */

if (function_exists('header_remove')) {
    header_remove('X-Powered-By');
}

$sendRouterHeaders = static function (): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Type: text/plain; charset=utf-8');
};

$renderHtmlError = static function (int $status, string $plainFallback, string $path): void {
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $isApi = str_starts_with($path, '/api/');
    if (!$isApi && str_contains($accept, 'text/html')) {
        $errorFile = __DIR__ . DIRECTORY_SEPARATOR . $status . '.php';
        if (is_file($errorFile)) {
            require $errorFile;
            return;
        }
    }
    http_response_code($status);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Type: text/plain; charset=utf-8');
    echo $plainFallback;
};

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';

// Reject null bytes, backslashes, and directory traversal attempts.
if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '..')) {
    http_response_code(400);
    $sendRouterHeaders();
    echo 'Bad Request';
    return true;
}

// Block hidden files, sensitive directories, and sensitive extensions.
if (
    preg_match('#(^|/)\.#', $path)
    || preg_match('#^/(app|database|logs|rgboosting-auth)(/|$)#i', $path)
    || preg_match('#/(SETUP|README|AGENTS)\.md$#i', $path)
    || preg_match('/\.(sql|log|ini|env|bak|md)$/i', $path)
) {
    $renderHtmlError(403, 'Forbidden', $path);
    return true;
}

// Never expose the router script itself or private API include files.
if ($path === '/router.php' || preg_match('#^/api/_#i', $path)) {
    $renderHtmlError(404, '404 Not Found', $path);
    return true;
}

$publicRoot = realpath(__DIR__);
if ($publicRoot === false) {
    $renderHtmlError(500, 'Internal Server Error', $path);
    return true;
}

$candidate = $path === '/'
    ? $publicRoot . DIRECTORY_SEPARATOR . 'index.php'
    : $publicRoot . $path;

$resolved = realpath($candidate);
if (
    $resolved !== false
    && is_file($resolved)
    && str_starts_with(strtolower($resolved), strtolower($publicRoot) . DIRECTORY_SEPARATOR)
) {
    return false; // Let the built-in server handle PHP/static files normally.
}

$renderHtmlError(404, '404 Not Found', $path);
return true;
