<?php

declare(strict_types=1);

/**
 * RG Boosting — shared page bootstrap for browser-rendered PHP views.
 * Starts the secure session only when required (or when a session cookie
 * already exists for public pages), exposing a CSRF token and current user.
 */

require_once __DIR__ . '/bootstrap.php';

/**
 * @param bool $requireSession Set to false on public landing pages to avoid
 *                             creating anonymous PHP sessions unnecessarily.
 * @return array{csrfToken: string, user: ?array}
 */
function rg_page_context(bool $requireSession = true): array
{
    static $contexts = [];
    $cacheKey = $requireSession ? 'required' : 'optional';
    if (isset($contexts[$cacheKey])) {
        return $contexts[$cacheKey];
    }

    if ($requireSession || rg_has_session_cookie()) {
        rg_session_start();
    }

    $user = null;
    if (session_status() === PHP_SESSION_ACTIVE && rg_is_authenticated()) {
        try {
            $user = rg_auth_current_user();
        } catch (Throwable $e) {
            rg_log('page', 'Unable to load current user', ['error' => $e->getMessage()]);
            $user = null;
        }
    }

    // Only issue a CSRF token when a session is required (auth/dashboard forms)
    // or when the visitor is actually authenticated (landing-page logout form).
    $csrfToken = ($requireSession || $user !== null) ? rg_csrf_token() : '';

    $contexts[$cacheKey] = [
        'csrfToken' => $csrfToken,
        'user' => $user,
    ];
    return $contexts[$cacheKey];
}
