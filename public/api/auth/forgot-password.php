<?php

declare(strict_types=1);

/**
 * RG Boosting â€” POST /api/auth/forgot-password.php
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
if (!$emailCheck['valid']) {
    rg_json_error(422, 'Please enter a valid email address.', ['email' => $emailCheck['message']], 'validation_failed');
}

rg_rate_limit_guard('forgot_password', $emailCheck['value'], 5, 3600, 'Too many password recovery requests. Please try again later.');

$mailDriver = strtolower((string) rg_env('MAIL_DRIVER', 'none'));

if ($mailDriver === 'none' || $mailDriver === '') {
    rg_rate_limit_hit('forgot_password', $emailCheck['value']);
    rg_json_response(503, [
        'success' => false,
        'code' => 'recovery_unavailable',
        'message' => 'Password recovery is not yet available because email delivery is not configured. No reset email was sent. Please contact support for assistance.',
        'recoveryAvailable' => false,
    ]);
}

// Email transport is configured in the future: issue a token and deliver it.
// (No transport is implemented in this phase, so this branch is a safe guard.)
rg_rate_limit_hit('forgot_password', $emailCheck['value']);
rg_log('auth', 'Password recovery requested but mail transport is not implemented', ['driver' => $mailDriver]);
rg_json_response(503, [
    'success' => false,
    'code' => 'recovery_unavailable',
    'message' => 'Password recovery is not yet available because email delivery is not configured. No reset email was sent. Please contact support for assistance.',
    'recoveryAvailable' => false,
]);
