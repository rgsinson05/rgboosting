<?php

declare(strict_types=1);

/**
 * RG Boosting — shared page bootstrap for browser-rendered PHP views.
 * Starts the secure session, exposes a CSRF token, and loads the current user.
 */

require_once __DIR__ . '/bootstrap.php';

rg_session_start();

/**
 * @return array{csrfToken: string, user: ?array}
 */
function rg_page_context(): array
{
    static $context = null;
    if ($context !== null) {
        return $context;
    }

    $user = null;
    if (rg_is_authenticated()) {
        try {
            $user = rg_auth_current_user();
        } catch (Throwable $e) {
            rg_log('page', 'Unable to load current user', ['error' => $e->getMessage()]);
            $user = null;
        }
    }

    $context = [
        'csrfToken' => rg_csrf_token(),
        'user' => $user,
    ];
    return $context;
}
