<?php

declare(strict_types=1);

/**
 * RG Boosting — server-side validation mirroring public/js/validation.js.
 * Every rule here must stay in sync with the frontend validation messages.
 */

const RG_EMAIL_REGEX = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u';
const RG_USERNAME_REGEX = '/^[A-Za-z0-9_]{3,20}$/';
const RG_PASSWORD_MAX_BYTES = 1024;

function rg_validate_email(string $raw): array
{
    $value = trim($raw);
    if ($value === '') {
        return ['valid' => false, 'value' => $value, 'message' => 'Please enter your email address.'];
    }
    if (strlen($value) > 254 || !preg_match(RG_EMAIL_REGEX, $value)) {
        return ['valid' => false, 'value' => $value, 'message' => 'Please enter a valid email address (e.g. name@example.com).'];
    }
    return ['valid' => true, 'value' => strtolower($value), 'message' => ''];
}

function rg_validate_username(string $raw): array
{
    $value = trim($raw);
    if ($value === '') {
        return ['valid' => false, 'value' => $value, 'message' => 'Please choose a username.'];
    }
    if (strlen($value) < 3) {
        return ['valid' => false, 'value' => $value, 'message' => 'Username must be at least 3 characters long.'];
    }
    if (strlen($value) > 20) {
        return ['valid' => false, 'value' => $value, 'message' => 'Username must not exceed 20 characters.'];
    }
    if (!preg_match(RG_USERNAME_REGEX, $value)) {
        return ['valid' => false, 'value' => $value, 'message' => 'Use only letters, numbers, and underscores (no spaces or special characters).'];
    }
    return ['valid' => true, 'value' => $value, 'message' => ''];
}

function rg_validate_identifier(string $raw): array
{
    $value = trim($raw);
    if ($value === '') {
        return ['valid' => false, 'value' => $value, 'mode' => '', 'message' => 'Please enter your email address or username.'];
    }
    if (str_contains($value, '@')) {
        $email = rg_validate_email($value);
        return [
            'valid' => $email['valid'],
            'value' => $value,
            'mode' => 'email',
            'message' => $email['valid'] ? '' : $email['message'],
        ];
    }
    $username = rg_validate_username($value);
    return [
        'valid' => $username['valid'],
        'value' => $value,
        'mode' => 'username',
        'message' => $username['valid'] ? '' : 'Enter a valid username (3–20 chars: letters, numbers, _) or email address.',
    ];
}

function rg_validate_login_password(string $raw): array
{
    if ($raw === '') {
        return ['valid' => false, 'message' => 'Please enter your password.'];
    }
    if (strlen($raw) < 8) {
        return ['valid' => false, 'message' => 'Password must be at least 8 characters long.'];
    }
    if (strlen($raw) > RG_PASSWORD_MAX_BYTES) {
        return ['valid' => false, 'message' => sprintf('Password must not exceed %d bytes.', RG_PASSWORD_MAX_BYTES)];
    }
    return ['valid' => true, 'message' => ''];
}

function rg_password_rules(string $password): array
{
    return [
        'minLength' => strlen($password) >= 8,
        'uppercase' => (bool) preg_match('/[A-Z]/', $password),
        'lowercase' => (bool) preg_match('/[a-z]/', $password),
        'number' => (bool) preg_match('/[0-9]/', $password),
        'special' => (bool) preg_match('/[^A-Za-z0-9\s]/', $password),
    ];
}

function rg_validate_signup_password(string $raw): array
{
    if ($raw === '') {
        return ['valid' => false, 'message' => 'Please create a password.'];
    }
    $rules = rg_password_rules($raw);
    if (!$rules['minLength']) {
        return ['valid' => false, 'message' => 'Password must be at least 8 characters long.'];
    }
    if (!$rules['uppercase']) {
        return ['valid' => false, 'message' => 'Include at least one uppercase letter (A–Z).'];
    }
    if (!$rules['lowercase']) {
        return ['valid' => false, 'message' => 'Include at least one lowercase letter (a–z).'];
    }
    if (!$rules['number']) {
        return ['valid' => false, 'message' => 'Include at least one number (0–9).'];
    }
    if (!$rules['special']) {
        return ['valid' => false, 'message' => 'Include at least one special character (e.g. !@#$%).'];
    }
    if (strlen($raw) > RG_PASSWORD_MAX_BYTES) {
        return ['valid' => false, 'message' => sprintf('Password must not exceed %d bytes.', RG_PASSWORD_MAX_BYTES)];
    }
    // Defensive guard if running in an environment where Argon2id is unavailable.
    if (!defined('PASSWORD_ARGON2ID') && strlen($raw) > 72) {
        return ['valid' => false, 'message' => 'Password must not exceed 72 bytes.'];
    }
    return ['valid' => true, 'message' => ''];
}

function rg_validate_confirm_password(string $password, string $confirm): array
{
    if ($confirm === '') {
        return ['valid' => false, 'message' => 'Please confirm your password.'];
    }
    if (!hash_equals($password, $confirm)) {
        return ['valid' => false, 'message' => 'Passwords do not match.'];
    }
    return ['valid' => true, 'message' => ''];
}

function rg_validate_terms(mixed $isChecked): array
{
    $accepted = $isChecked === true || $isChecked === 1 || $isChecked === '1' || $isChecked === 'true' || $isChecked === 'on';
    if (!$accepted) {
        return ['valid' => false, 'message' => 'You must agree to the Terms & Conditions to create an account.'];
    }
    return ['valid' => true, 'message' => ''];
}
