<?php

declare(strict_types=1);

/**
 * RG Boosting — database-backed rate limiting for login/registration/recovery.
 * Keys are hashed so raw identifiers are never stored.
 */

function rg_rate_limit_key(string $action, string $identifier = ''): string
{
    return hash('sha256', $action . '|' . rg_client_ip() . '|' . strtolower(trim($identifier)));
}

/**
 * @return array{allowed: bool, retry_after: int, remaining: int}
 */
function rg_rate_limit_check(string $action, string $identifier, int $maxAttempts, int $windowSeconds): array
{
    $pdo = Database::connection();
    $key = rg_rate_limit_key($action, $identifier);
    $since = date('Y-m-d H:i:s', time() - $windowSeconds);

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS attempts, MAX(attempted_at) AS last_attempt
         FROM rate_limit_attempts
         WHERE limit_key = :limit_key AND attempted_at >= :since'
    );
    $stmt->execute([':limit_key' => $key, ':since' => $since]);
    $row = $stmt->fetch();

    $attempts = (int) ($row['attempts'] ?? 0);
    if ($attempts >= $maxAttempts) {
        $last = $row['last_attempt'] ?? null;
        $retryAfter = $windowSeconds;
        if (is_string($last)) {
            $elapsed = time() - strtotime($last);
            $retryAfter = max(1, $windowSeconds - max(0, $elapsed));
        }
        return ['allowed' => false, 'retry_after' => $retryAfter, 'remaining' => 0];
    }

    return ['allowed' => true, 'retry_after' => 0, 'remaining' => max(0, $maxAttempts - $attempts)];
}

function rg_rate_limit_hit(string $action, string $identifier): void
{
    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        'INSERT INTO rate_limit_attempts (limit_key, action, attempted_at) VALUES (:limit_key, :action, NOW())'
    );
    $stmt->execute([
        ':limit_key' => rg_rate_limit_key($action, $identifier),
        ':action' => $action,
    ]);

    // Lightweight opportunistic cleanup of expired rows (older than 24h).
    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM rate_limit_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function rg_rate_limit_clear(string $action, string $identifier): void
{
    $pdo = Database::connection();
    $stmt = $pdo->prepare('DELETE FROM rate_limit_attempts WHERE limit_key = :limit_key');
    $stmt->execute([':limit_key' => rg_rate_limit_key($action, $identifier)]);
}

function rg_rate_limit_guard(string $action, string $identifier, int $maxAttempts, int $windowSeconds, ?string $customMessage = null): void
{
    $state = rg_rate_limit_check($action, $identifier, $maxAttempts, $windowSeconds);
    if (!$state['allowed']) {
        $minutes = (int) ceil($state['retry_after'] / 60);
        if (!headers_sent()) {
            header('Retry-After: ' . $state['retry_after']);
        }
        rg_log('security', 'Rate limit exceeded', ['action' => $action, 'ip' => rg_client_ip()]);
        rg_json_error(
            429,
            $customMessage ?? sprintf('Too many attempts. Please try again in about %d minute%s.', max(1, $minutes), $minutes === 1 ? '' : 's'),
            [],
            'rate_limited'
        );
    }
}
