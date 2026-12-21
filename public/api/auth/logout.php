<?php

declare(strict_types=1);

/**
 * RG Boosting — POST /api/auth/logout.php
 * Requires POST + valid CSRF token. Destroys the authenticated session.
 */

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

rg_require_method('POST');

$body = rg_read_json_body();

rg_session_start();
rg_require_csrf($body);

$wasAuthenticated = rg_is_authenticated();
rg_logout();
rg_log('auth', 'User logged out', ['was_authenticated' => $wasAuthenticated]);

if (!headers_sent()) {
    header('Location: /login.php', true, 303);
    header('Cache-Control: no-store');
}
exit;
