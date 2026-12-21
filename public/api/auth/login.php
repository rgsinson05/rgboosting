<?php

declare(strict_types=1);

/**
 * RG Boosting — POST /api/auth/login.php
 *
 * Remember Me is intentionally disabled until a proper persistent-token
 * mechanism is implemented. Session lifetime strictly follows server rules.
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

$errors = [];
$identifierCheck = rg_validate_identifier($identifierRaw);
if (!$identifierCheck['valid']) {
    $errors['identifier'] = $identifierCheck['message'];
}
$passwordCheck = rg_validate_login_password($password);
if (!$passwordCheck['valid']) {
    $errors['password'] = $passwordCheck['message'];
}

try {
    $pdo = Database::connection();

    if ($errors !== []) {
        // Count invalid-format submissions against the IP bucket (returns 429 if exceeded).
        rg_rate_limit_guard_consume($pdo, 'login', '', 'Too many login attempts. Please wait a few minutes and try again.');
        rg_json_error(422, 'Please fix the highlighted fields before logging in.', $errors, 'validation_failed');
    }

    // Atomically enforce both IP-only and identifier+IP limits and reserve 1 row per bucket.
    $reservedIds = rg_rate_limit_guard_consume(
        $pdo,
        'login',
        $identifierCheck['value'],
        'Too many login attempts. Please wait a few minutes and try again.'
    );

    $user = rg_auth_find_by_identifier($pdo, $identifierCheck['value']);

    // Always run a password_verify matching the active algorithm to equalize timing.
    if ($user === null) {
        password_verify($password, rg_password_dummy_hash());
        rg_json_error(401, 'Invalid username/email or password.', [], 'invalid_credentials');
    }

    if (!rg_auth_verify_password($pdo, $user, $password)) {
        rg_log('auth', 'Failed login attempt', ['user_id' => (int) $user['id']]);
        rg_json_error(401, 'Invalid username/email or password.', [], 'invalid_credentials');
    }

    if ($user['status'] !== 'active') {
        rg_log('auth', 'Login blocked for non-active account', ['user_id' => (int) $user['id'], 'status' => $user['status']]);
        rg_json_error(403, 'This account is not active. Please contact support for assistance.', [], 'account_inactive');
    }

    // Successful authentication: release only this request's reserved rows and clear
    // the identifier+IP bucket. Prior failed attempts in the IP bucket remain intact.
    rg_rate_limit_release_ids($pdo, $reservedIds);
    rg_rate_limit_clear('login', $identifierCheck['value'], 'id');

    $update = $pdo->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $update->execute([':id' => (int) $user['id']]);

    rg_auth_login_session($user);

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
