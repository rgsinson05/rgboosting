<?php

declare(strict_types=1);

/**
 * RG Boosting — secure PHP session management.
 */

function rg_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = rg_is_https();
    $secureCookie = rg_env_bool('SESSION_COOKIE_SECURE', false) || $https;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $secureCookie ? '1' : '0');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cache_limiter', 'nocache');
    ini_set('session.gc_maxlifetime', '43200');

    session_name(rg_env('SESSION_NAME', 'rgboosting_session'));

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        rg_log('session', 'Failed to start session');
        throw new RuntimeException('Unable to start session.');
    }

    rg_session_guard_against_fixation_and_idle();
}

function rg_session_guard_against_fixation_and_idle(): void
{
    $now = time();
    $idleTimeout = rg_env_int('SESSION_IDLE_TIMEOUT', 7200);
    $absoluteTimeout = rg_env_int('SESSION_ABSOLUTE_TIMEOUT', 43200);

    if (!isset($_SESSION['_created_at']) || !is_int($_SESSION['_created_at'])) {
        $_SESSION['_created_at'] = $now;
    }

    $lastActivity = $_SESSION['_last_activity'] ?? $now;
    if (!is_int($lastActivity)) {
        $lastActivity = $now;
    }

    $idleExpired = $idleTimeout > 0 && ($now - $lastActivity) > $idleTimeout;
    $absoluteExpired = $absoluteTimeout > 0 && ($now - (int) $_SESSION['_created_at']) > $absoluteTimeout;

    if ($idleExpired || $absoluteExpired) {
        rg_destroy_session_data();
        return;
    }

    $_SESSION['_last_activity'] = $now;
}

/**
 * Regenerate the session ID after a privilege change (login/registration).
 * Keeps session data while invalidating the old ID.
 */
function rg_session_regenerate(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        rg_session_start();
    }
    session_regenerate_id(true);
    $_SESSION['_last_activity'] = time();
}

function rg_is_authenticated(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

function rg_current_user_id(): ?int
{
    return rg_is_authenticated() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Destroy only the authenticated identity and rotate the session ID.
 */
function rg_logout(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        rg_session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/**
 * Clear and destroy the session data without calling session_destroy() twice.
 */
function rg_destroy_session_data(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
