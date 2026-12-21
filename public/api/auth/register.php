<?php

declare(strict_types=1);

/**
 * RG Boosting — POST /api/auth/register.php
 */

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

rg_require_method('POST');

$body = rg_read_json_body();
if ($body === null) {
    rg_json_error(400, 'Invalid request body. Expected JSON.', [], 'invalid_json');
}

rg_session_start();
rg_require_csrf($body);

$usernameRaw = isset($body['username']) && is_string($body['username']) ? $body['username'] : '';
$emailRaw = isset($body['email']) && is_string($body['email']) ? $body['email'] : '';
$password = isset($body['password']) && is_string($body['password']) ? $body['password'] : '';
$confirmPassword = isset($body['confirmPassword']) && is_string($body['confirmPassword']) ? $body['confirmPassword'] : '';
$termsAccepted = $body['terms'] ?? false;

$errors = [];

$usernameCheck = rg_validate_username($usernameRaw);
if (!$usernameCheck['valid']) {
    $errors['username'] = $usernameCheck['message'];
}

$emailCheck = rg_validate_email($emailRaw);
if (!$emailCheck['valid']) {
    $errors['email'] = $emailCheck['message'];
}

$passwordCheck = rg_validate_signup_password($password);
if (!$passwordCheck['valid']) {
    $errors['password'] = $passwordCheck['message'];
}

$confirmCheck = rg_validate_confirm_password($password, $confirmPassword);
if (!$confirmCheck['valid']) {
    $errors['confirmPassword'] = $confirmCheck['message'];
}

$termsCheck = rg_validate_terms($termsAccepted);
if (!$termsCheck['valid']) {
    $errors['terms'] = $termsCheck['message'];
}

if ($errors !== []) {
    try {
        $pdo = Database::connection();
        rg_rate_limit_guard_consume($pdo, 'register', '', 'Too many registration attempts. Please try again later.');
    } catch (Throwable) {
        // Still return validation error if DB is unavailable.
    }
    rg_json_error(422, 'Please review and complete all required fields.', $errors, 'validation_failed');
}

$username = $usernameCheck['value'];
$email = $emailCheck['value'];

try {
    $pdo = Database::connection();

    // Count every registration attempt (including duplicates and successes) exactly once
    // across both IP-only and email+IP buckets under an advisory lock.
    rg_rate_limit_guard_consume($pdo, 'register', $email, 'Too many registration attempts. Please try again later.');

    // Pre-check for clear field-level duplicate messages.
    $fieldErrors = [];
    if (rg_auth_username_exists($pdo, $username)) {
        $fieldErrors['username'] = 'That username is already taken. Please choose another.';
    }
    if (rg_auth_email_exists($pdo, $email)) {
        $fieldErrors['email'] = 'An account with this email address already exists. Try logging in instead.';
    }
    if ($fieldErrors !== []) {
        rg_json_error(409, 'An account with those details already exists.', $fieldErrors, 'duplicate_account');
    }

    $userId = rg_auth_create_user($pdo, $username, $email, $password);

    $user = rg_auth_find_by_id($pdo, $userId);
    if ($user === null) {
        throw new RuntimeException('User lookup failed immediately after creation.');
    }

    rg_auth_login_session($user);

    rg_log('auth', 'User registered', ['user_id' => $userId, 'username' => $username]);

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
    ], 201, 'Account created successfully.');
} catch (PDOException $e) {
    // Unique index race condition (another request inserted the same value).
    if ($e->getCode() === '23000') {
        $driverMessage = $e->errorInfo[2] ?? '';
        $fieldErrors = [];
        if (stripos($driverMessage, 'uq_users_username') !== false) {
            $fieldErrors['username'] = 'That username is already taken. Please choose another.';
        }
        if (stripos($driverMessage, 'uq_users_email') !== false) {
            $fieldErrors['email'] = 'An account with this email address already exists. Try logging in instead.';
        }
        if ($fieldErrors === []) {
            $fieldErrors['username'] = 'That username is already taken. Please choose another.';
        }
        rg_json_error(409, 'An account with those details already exists.', $fieldErrors, 'duplicate_account');
    }
    rg_log('auth', 'Registration database error', ['error' => $e->getMessage()]);
    rg_json_error(500, 'Unable to complete registration right now. Please try again later.', [], 'server_error');
} catch (RuntimeException $e) {
    rg_log('auth', 'Registration unavailable', ['error' => $e->getMessage()]);
    rg_json_error(503, 'Registration is temporarily unavailable. Please try again shortly.', [], 'service_unavailable');
}
