<?php

declare(strict_types=1);

/**
 * RG Boosting — POST /api/auth/login.php
 */

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

rg_require_method('POST');

$body = rg_read_json_body();
if ($body === null) {
    rg_json_error(400, 'Invalid request body. Expected JSON.', [], 'invalid_json');
}

rg_session_start();
rg_require_csrf($body);

$identifierRaw = isset($body['identifier']) && is_string($body['identifier']) ? $body['identifier'] : '';
$password = isset($body['password']) && is_string($body['password']) ? $body['password'] : '';
$remember = (bool) ($body['remember'] ?? false);

$errors = [];
$identifierCheck = rg_validate_identifier($identifierRaw);
if (!$identifierCheck['valid']) {
    $errors['identifier'] = $identifierCheck['message'];
}
$passwordCheck = rg_validate_login_password($password);
if (!$passwordCheck['valid']) {
    $errors['password'] = $passwordCheck['message'];
}
if ($errors !== []) {
    rg_json_error(422, 'Please fix the highlighted fields before logging in.', $errors, 'validation_failed');
}

rg_rate_limit_guard('login', $identifierRaw, 10, 900, 'Too many login attempts. Please wait a few minutes and try again.');

try {
    $pdo = Database::connection();
    $user = rg_auth_find_by_identifier($pdo, $identifierCheck['value']);

    // Always perform a password_verify-equivalent operation to reduce timing leaks.
    $dummyHash = '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    if ($user === null) {
        password_verify($password, $dummyHash);
        rg_rate_limit_hit('login', $identifierRaw);
        rg_json_error(401, 'Invalid username/email or password.', [], 'invalid_credentials');
    }

    if (!rg_auth_verify_password($pdo, $user, $password)) {
        rg_rate_limit_hit('login', $identifierRaw);
        rg_log('auth', 'Failed login attempt', ['user_id' => (int) $user['id']]);
        rg_json_error(401, 'Invalid username/email or password.', [], 'invalid_credentials');
    }

    if ($user['status'] !== 'active') {
        rg_rate_limit_hit('login', $identifierRaw);
        rg_log('auth', 'Login blocked for non-active account', ['user_id' => (int) $user['id'], 'status' => $user['status']]);
        rg_json_error(403, 'This account is not active. Please contact support for assistance.', [], 'account_inactive');
    }

    // Successful authentication.
    rg_rate_limit_clear('login', $identifierRaw);

    $update = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $update->execute([':id' => (int) $user['id']]);

    rg_auth_login_session($user);

    if ($remember) {
        // Extend the session cookie lifetime when the user opted in.
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    rg_log('auth', 'User logged in', ['user_id' => (int) $user['id']]);

    rg_json_success([
        'user' => [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
        ],
        'redirect' => '/dashboard.php',
        'csrfToken' => rg_csrf_token(),
    ], 200, 'Login successful.');
} catch (PDOException $e) {
    rg_log('auth', 'Login database error', ['error' => $e->getMessage()]);
    rg_json_error(500, 'Unable to complete login right now. Please try again later.', [], 'server_error');
} catch (RuntimeException $e) {
    rg_log('auth', 'Login unavailable', ['error' => $e->getMessage()]);
    rg_json_error(503, 'Login is temporarily unavailable. Please try again shortly.', [], 'service_unavailable');
}
