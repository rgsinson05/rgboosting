<?php

declare(strict_types=1);

/**
 * RG Boosting — shared helper functions: JSON responses, escaping, client IP.
 */

function rg_json_response(int $statusCode, array $payload): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rg_json_error(int $statusCode, string $message, array $errors = [], string $code = 'error'): never
{
    $payload = [
        'success' => false,
        'code' => $code,
        'message' => $message,
    ];
    if ($errors !== []) {
        $payload['errors'] = $errors;
    }
    rg_json_response($statusCode, $payload);
}

function rg_json_success(array $data = [], int $statusCode = 200, string $message = ''): never
{
    $payload = ['success' => true];
    if ($message !== '') {
        $payload['message'] = $message;
    }
    foreach ($data as $key => $value) {
        $payload[$key] = $value;
    }
    rg_json_response($statusCode, $payload);
}

/**
 * Read and decode a JSON request body.
 * Returns null when the body is not valid JSON or not an object.
 */
function rg_read_json_body(): ?array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }
    return $decoded;
}

/**
 * Require the request to use a specific HTTP method; otherwise emit 405.
 */
function rg_require_method(string $method): void
{
    $actual = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($actual !== strtoupper($method)) {
        if (!headers_sent()) {
            header('Allow: ' . strtoupper($method));
        }
        rg_json_error(405, 'Method not allowed.', [], 'method_not_allowed');
    }
}

/**
 * HTML-escape a value for safe output in templates.
 */
function rg_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Determine whether the current request is HTTPS.
 */
function rg_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/**
 * Best-effort client IP for rate limiting only. Not used for security decisions.
 */
function rg_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return is_string($ip) && $ip !== '' ? $ip : '0.0.0.0';
}

/**
 * Structured server-side log for security events (never logs passwords).
 */
function rg_log(string $channel, string $message, array $context = []): void
{
    $line = sprintf(
        '[%s] [%s] %s %s',
        date('c'),
        $channel,
        $message,
        $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
    error_log(trim($line));
}
