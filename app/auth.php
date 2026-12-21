<?php

declare(strict_types=1);

/**
 * RG Boosting — authentication domain logic.
 *
 * Password hashing uses Argon2id (no 72-byte truncation limit) when available,
 * with transparent verification and upgrade of legacy bcrypt ($2y$) hashes
 * via password_needs_rehash() on successful login.
 */

function rg_password_algo(): string|int
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}

/**
 * @return array<string, int>
 */
function rg_password_options(): array
{
    if (defined('PASSWORD_ARGON2ID') && rg_password_algo() === PASSWORD_ARGON2ID) {
        return [
            'memory_cost' => 32768, // 32 MiB (above OWASP 19 MiB minimum)
            'time_cost' => 2,
            'threads' => 1,
        ];
    }
    return ['cost' => 12];
}

/**
 * Dummy hash matching the active algorithm to equalize unknown-user timing.
 */
function rg_password_dummy_hash(): string
{
    if (defined('PASSWORD_ARGON2ID') && rg_password_algo() === PASSWORD_ARGON2ID) {
        return '$argon2id$v=19$m=32768,t=2,p=1$U0Jhc2RvM1lPMWRPeXFzQQ$k15pLbEyn5jHZW87SdaF2T2/FXxlmVhUlF7yrhRZ8rg';
    }
    return '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
}

/**
 * Find a user by username or email (case-insensitive via table collation).
 */
function rg_auth_find_by_identifier(PDO $pdo, string $identifier): ?array
{
    $trimmed = trim($identifier);
    $isEmail = str_contains($trimmed, '@');
    $sql = $isEmail
        ? 'SELECT id, username, email, password_hash, role, status, last_login_at, created_at
           FROM users WHERE email = :identifier LIMIT 1'
        : 'SELECT id, username, email, password_hash, role, status, last_login_at, created_at
           FROM users WHERE username = :identifier LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':identifier' => $isEmail ? strtolower($trimmed) : $trimmed]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function rg_auth_find_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, email, role, status, last_login_at, created_at, updated_at
         FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function rg_auth_username_exists(PDO $pdo, string $username): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
    $stmt->execute([':username' => $username]);
    return $stmt->fetchColumn() !== false;
}

function rg_auth_email_exists(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => strtolower($email)]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Create a user row. Returns the new user ID.
 * Throws PDOException with SQLSTATE 23000 on duplicate username/email.
 */
function rg_auth_create_user(PDO $pdo, string $username, string $email, string $password): int
{
    $hash = password_hash($password, rg_password_algo(), rg_password_options());
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Password hashing failed.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash, role, status, created_at, updated_at)
         VALUES (:username, :email, :password_hash, :role, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':username' => $username,
        ':email' => strtolower($email),
        ':password_hash' => $hash,
        ':role' => 'user',
        ':status' => 'active',
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Verify a password against a stored hash and transparently upgrade the hash
 * (e.g. legacy bcrypt $2y$ -> Argon2id) when password_needs_rehash() is true.
 */
function rg_auth_verify_password(PDO $pdo, array $user, string $password): bool
{
    $hash = (string) ($user['password_hash'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return false;
    }
    $algo = rg_password_algo();
    $options = rg_password_options();
    if (password_needs_rehash($hash, $algo, $options)) {
        $newHash = password_hash($password, $algo, $options);
        if (is_string($newHash) && $newHash !== '') {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = UTC_TIMESTAMP() WHERE id = :id');
            $stmt->execute([':hash' => $newHash, ':id' => (int) $user['id']]);
        }
    }
    return true;
}

/**
 * Establish an authenticated session for a user.
 */
function rg_auth_login_session(array $user): void
{
    rg_session_regenerate();

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['role'] = (string) ($user['role'] ?? 'user');
    $_SESSION['auth_time'] = time();
    $_SESSION['_created_at'] = time();
    $_SESSION['_last_activity'] = time();

    // Rotate the CSRF token on privilege change.
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Fetch the authenticated user from the database.
 * Returns null (and clears the session identity) when the user no longer
 * exists or is no longer active.
 */
function rg_auth_current_user(): ?array
{
    $id = rg_current_user_id();
    if ($id === null) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $user = rg_auth_find_by_id($pdo, $id);
    } catch (Throwable $e) {
        rg_log('auth', 'Current user lookup failed', ['error' => $e->getMessage()]);
        return null;
    }

    if ($user === null || $user['status'] !== 'active') {
        // Clear identity and rotate ID in place without a destroy/restart cycle.
        rg_session_invalidate_identity();
        return null;
    }

    return $user;
}

/**
 * Generate a password reset token for a user, storing only its SHA-256 hash.
 * Returns the raw token (to be placed in the reset link) or null on failure.
 * Prepared for the future email-delivery phase; not used while MAIL_DRIVER=none.
 */
function rg_auth_create_password_reset_token(PDO $pdo, int $userId, int $ttlSeconds = 3600): ?string
{
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttlSeconds);

    // Invalidate any previous unused tokens for this user.
    $invalidate = $pdo->prepare(
        'UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = :user_id AND used_at IS NULL'
    );
    $invalidate->execute([':user_id' => $userId]);

    $stmt = $pdo->prepare(
        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
         VALUES (:user_id, :token_hash, :expires_at, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':token_hash' => $tokenHash,
        ':expires_at' => $expiresAt,
    ]);

    return $rawToken;
}

/**
 * Validate a raw reset token. Returns the matching user ID when valid.
 */
function rg_auth_validate_password_reset_token(PDO $pdo, string $rawToken): ?int
{
    $tokenHash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare(
        'SELECT user_id FROM password_reset_tokens
         WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => $tokenHash]);
    $userId = $stmt->fetchColumn();
    return $userId === false ? null : (int) $userId;
}
