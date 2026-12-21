<?php

declare(strict_types=1);

/**
 * RG Boosting — POST /api/auth/forgot-password.php
 *
 * Password recovery is intentionally NOT simulated. Email delivery is not
 * configured in this phase, so the endpoint clearly reports that recovery is
 * unavailable. The token generation/validation primitives in app/auth.php and
 * the `password_reset_tokens` table are ready for a future email transport.
 */

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

rg_require_method('POST');

$body = rg_read_json_body();
if ($body === null) {
    rg_json_error(400, 'Invalid request body. Expected JSON.', [], 'invalid_json');
}

rg_session_start();
rg_require_csrf($body);

$emailRaw = isset($body['email']) && is_string($body['email']) ? $body['email'] : '';
$emailCheck = rg_validate_email($emailRaw);

try {
    $pdo = Database::connection();

    if (!$emailCheck['valid']) {
        rg_rate_limit_guard_consume($pdo, 'forgot_password', '', 'Too many password recovery requests. Please try again later.');
        rg_json_error(422, 'Please enter a valid email address.', ['email' => $emailCheck['message']], 'validation_failed');
    }

    // Count every recovery request across both IP-only and email+IP buckets regardless
    // of whether the submitted email exists.
    rg_rate_limit_guard_consume($pdo, 'forgot_password', $emailCheck['value'], 'Too many password recovery requests. Please try again later.');
} catch (PDOException $e) {
    rg_log('auth', 'Password recovery database error', ['error' => $e->getMessage()]);
    rg_json_error(500, 'Unable to process your request right now. Please try again later.', [], 'server_error');
} catch (RuntimeException $e) {
    rg_log('auth', 'Password recovery unavailable', ['error' => $e->getMessage()]);
    rg_json_error(503, 'Password recovery is temporarily unavailable. Please try again shortly.', [], 'service_unavailable');
}

$mailDriver = strtolower((string) rg_env('MAIL_DRIVER', 'none'));

if ($mailDriver === 'none' || $mailDriver === '') {
    rg_json_response(503, [
        'success' => false,
        'code' => 'recovery_unavailable',
        'message' => 'Password recovery is not yet available because email delivery is not configured. No reset email was sent. Please contact support for assistance.',
        'recoveryAvailable' => false,
    ]);
}

// Email transport is configured in the future: issue a token and deliver it.
// (No transport is implemented in this phase, so this branch is a safe guard.)
rg_log('auth', 'Password recovery requested but mail transport is not implemented', ['driver' => $mailDriver]);
rg_json_response(503, [
    'success' => false,
    'code' => 'recovery_unavailable',
    'message' => 'Password recovery is not yet available because email delivery is not configured. No reset email was sent. Please contact support for assistance.',
    'recoveryAvailable' => false,
]);
