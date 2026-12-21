<?php

declare(strict_types=1);

/**
 * RG Boosting — CSRF protection.
 * A per-session token is embedded into the auth pages and must be sent
 * back via the X-CSRF-Token header (or `csrf_token` body field).
 */

function rg_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        rg_session_start();
    }
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function rg_csrf_validate(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        rg_session_start();
    }
    $expected = $_SESSION['_csrf_token'] ?? null;
    if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function rg_csrf_from_request(?array $body = null): ?string
{
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($header) && $header !== '') {
        return $header;
    }
    if (is_array($body) && isset($body['csrf_token']) && is_string($body['csrf_token']) && $body['csrf_token'] !== '') {
        return $body['csrf_token'];
    }
    if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    return null;
}

function rg_require_csrf(?array $body = null): void
{
    if (!rg_csrf_validate(rg_csrf_from_request($body))) {
        rg_log('security', 'CSRF validation failed', ['ip' => rg_client_ip(), 'uri' => $_SERVER['REQUEST_URI'] ?? '']);
        rg_json_error(403, 'Your session token is missing or invalid. Refresh the page and try again.', [], 'csrf_failed');
    }
}
