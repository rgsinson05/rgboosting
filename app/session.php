<?php

declare(strict_types=1);

/**
 * RG Boosting — secure PHP session management.
 */

function rg_session_name(): string
{
    $name = trim((string) rg_env('SESSION_NAME', 'rgboosting_session'));
    return $name !== '' ? $name : 'rgboosting_session';
}

/**
 * Check whether the incoming request already carries a session cookie.
 * Used to avoid creating unnecessary sessions for anonymous public visitors.
 */
function rg_has_session_cookie(): bool
{
    $name = rg_session_name();
    return isset($_COOKIE[$name]) && is_string($_COOKIE[$name]) && $_COOKIE[$name] !== '';
}

function rg_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secureCookie = rg_cookie_is_secure();
    $absoluteTimeout = rg_env_int('SESSION_ABSOLUTE_TIMEOUT', 43200);
    $gcMaxLifetime = max(43200, $absoluteTimeout);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $secureCookie ? '1' : '0');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cache_limiter', 'nocache');
    ini_set('session.gc_maxlifetime', (string) $gcMaxLifetime);

    session_name(rg_session_name());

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
        // Rotate and clear in place instead of destroying and restarting in the same request.
        rg_session_invalidate_identity();
        return;
    }

    $_SESSION['_last_activity'] = $now;
}

/**
 * Clear session identity and rotate the session ID without a destroy/restart cycle.
 * Keeps the session usable for fresh CSRF tokens on login/redirect flows.
 */
function rg_session_invalidate_identity(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $now = time();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['_created_at'] = $now;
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
 * Fully destroy the session and expire its cookie (used on explicit logout).
 */
function rg_logout(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!rg_has_session_cookie()) {
            return;
        }
        rg_session_start();
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?: '',
            'secure' => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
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
