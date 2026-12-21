<?php

declare(strict_types=1);

/**
 * RG Boosting — layered database-backed rate limiting (UTC + advisory locks).
 *
 * Applies two independent layers per endpoint:
 *   1. IP-based limit (`<action>_ip`) — prevents bypassing by rotating identifiers.
 *   2. Identifier + IP limit (`<action>_id`) — isolates per-account bursts without
 *      locking out unrelated users on the same network.
 *
 * Keys are SHA-256 hashed so raw IPs and identifiers are never stored.
 * Uses UTC timestamps (`UTC_TIMESTAMP()` / `gmdate`) and MySQL `GET_LOCK()`
 * so concurrent bursts cannot bypass limits via TOCTOU races.
 */

const RG_RATE_LIMIT_DEFAULTS = [
    'login' => [
        'ip' => ['max' => 25, 'window' => 900, 'max_env' => 'RATE_LIMIT_LOGIN_IP_MAX', 'window_env' => 'RATE_LIMIT_LOGIN_IP_WINDOW'],
        'id' => ['max' => 10, 'window' => 900, 'max_env' => 'RATE_LIMIT_LOGIN_ID_MAX', 'window_env' => 'RATE_LIMIT_LOGIN_ID_WINDOW'],
    ],
    'register' => [
        'ip' => ['max' => 10, 'window' => 3600, 'max_env' => 'RATE_LIMIT_REGISTER_IP_MAX', 'window_env' => 'RATE_LIMIT_REGISTER_IP_WINDOW'],
        'id' => ['max' => 5, 'window' => 3600, 'max_env' => 'RATE_LIMIT_REGISTER_ID_MAX', 'window_env' => 'RATE_LIMIT_REGISTER_ID_WINDOW'],
    ],
    'forgot_password' => [
        'ip' => ['max' => 10, 'window' => 3600, 'max_env' => 'RATE_LIMIT_FORGOT_IP_MAX', 'window_env' => 'RATE_LIMIT_FORGOT_IP_WINDOW'],
        'id' => ['max' => 5, 'window' => 3600, 'max_env' => 'RATE_LIMIT_FORGOT_ID_MAX', 'window_env' => 'RATE_LIMIT_FORGOT_ID_WINDOW'],
    ],
];

/**
 * @return array{max: int, window: int}
 */
function rg_rate_limit_config(string $action, string $scope): array
{
    $def = RG_RATE_LIMIT_DEFAULTS[$action][$scope] ?? null;
    if ($def === null) {
        return ['max' => 10, 'window' => 900];
    }

    $max = max(1, rg_env_int($def['max_env'], $def['max']));
    $window = max(60, rg_env_int($def['window_env'], $def['window']));
    return ['max' => $max, 'window' => $window];
}

function rg_rate_limit_bucket_action(string $action, string $scope): string
{
    return substr($action . '_' . $scope, 0, 32);
}

function rg_rate_limit_key(string $action, string $identifier = '', string $scope = 'id'): string
{
    $ip = rg_client_ip();
    if ($scope === 'ip') {
        return hash('sha256', $action . '|ip|' . $ip);
    }
    return hash('sha256', $action . '|id|' . $ip . '|' . strtolower(trim($identifier)));
}

function rg_rate_limit_lock_name(string $action): string
{
    return 'rg_rl_' . substr(hash('sha256', $action . '|' . rg_client_ip()), 0, 58);
}

/**
 * Compute remaining wait time (seconds) for a bucket using UTC timestamps.
 *
 * @return array{allowed: bool, retry_after: int, remaining: int, attempts: int}
 */
function rg_rate_limit_check_key(PDO $pdo, string $key, int $maxAttempts, int $windowSeconds): array
{
    $since = gmdate('Y-m-d H:i:s', time() - $windowSeconds);

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS attempts, MIN(attempted_at) AS oldest_attempt
         FROM rate_limit_attempts
         WHERE limit_key = :limit_key AND attempted_at >= :since'
    );
    $stmt->execute([':limit_key' => $key, ':since' => $since]);
    $row = $stmt->fetch();

    $attempts = (int) ($row['attempts'] ?? 0);
    if ($attempts >= $maxAttempts) {
        $oldest = $row['oldest_attempt'] ?? null;
        $retryAfter = $windowSeconds;
        if (is_string($oldest) && $oldest !== '') {
            try {
                $oldestTs = (new DateTimeImmutable($oldest, new DateTimeZone('UTC')))->getTimestamp();
                $elapsed = time() - $oldestTs;
                $retryAfter = max(1, $windowSeconds - max(0, $elapsed));
            } catch (Throwable) {
                $retryAfter = $windowSeconds;
            }
        }
        return [
            'allowed' => false,
            'retry_after' => $retryAfter,
            'remaining' => 0,
            'attempts' => $attempts,
        ];
    }

    return [
        'allowed' => true,
        'retry_after' => 0,
        'remaining' => max(0, $maxAttempts - $attempts),
        'attempts' => $attempts,
    ];
}

/**
 * @return array{allowed: bool, retry_after: int, remaining: int}
 */
function rg_rate_limit_check(string $action, string $identifier, int $maxAttempts, int $windowSeconds, string $scope = 'id'): array
{
    $pdo = Database::connection();
    $key = rg_rate_limit_key($action, $identifier, $scope);
    $state = rg_rate_limit_check_key($pdo, $key, $maxAttempts, $windowSeconds);
    return [
        'allowed' => $state['allowed'],
        'retry_after' => $state['retry_after'],
        'remaining' => $state['remaining'],
    ];
}

function rg_rate_limit_cleanup_maybe(PDO $pdo): void
{
    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM rate_limit_attempts WHERE attempted_at < (UTC_TIMESTAMP() - INTERVAL 1 DAY)');
    }
}

function rg_rate_limit_hit(string $action, string $identifier = '', string $scope = 'id'): int
{
    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        'INSERT INTO rate_limit_attempts (limit_key, action, attempted_at) VALUES (:limit_key, :action, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':limit_key' => rg_rate_limit_key($action, $identifier, $scope),
        ':action' => rg_rate_limit_bucket_action($action, $scope),
    ]);
    $insertId = (int) $pdo->lastInsertId();
    rg_rate_limit_cleanup_maybe($pdo);
    return $insertId;
}

/**
 * Atomically check both IP and (optional) identifier+IP limits and record one
 * attempt row per active bucket under a MySQL advisory lock.
 *
 * Returns inserted row IDs so endpoints like login can release only their own
 * optimistic row upon successful authentication (without erasing prior failures).
 *
 * @return array{allowed: bool, scope: string, retry_after: int, ids: list<int>}
 */
function rg_rate_limit_consume(PDO $pdo, string $action, string $identifier = ''): array
{
    $ipCfg = rg_rate_limit_config($action, 'ip');
    $ipKey = rg_rate_limit_key($action, '', 'ip');

    $normalizedId = strtolower(trim($identifier));
    $checkId = $normalizedId !== '';
    $idCfg = $checkId ? rg_rate_limit_config($action, 'id') : null;
    $idKey = $checkId ? rg_rate_limit_key($action, $normalizedId, 'id') : '';

    $lockName = rg_rate_limit_lock_name($action);
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(:name, 5)');
    $lockStmt->execute([':name' => $lockName]);
    $locked = (int) $lockStmt->fetchColumn() === 1;

    try {
        if (!$locked) {
            rg_log('security', 'Rate limit lock timeout', ['action' => $action]);
            return ['allowed' => false, 'scope' => 'ip', 'retry_after' => 5, 'ids' => []];
        }

        $ipState = rg_rate_limit_check_key($pdo, $ipKey, $ipCfg['max'], $ipCfg['window']);
        if (!$ipState['allowed']) {
            return [
                'allowed' => false,
                'scope' => 'ip',
                'retry_after' => $ipState['retry_after'],
                'ids' => [],
            ];
        }

        if ($checkId && $idCfg !== null) {
            $idState = rg_rate_limit_check_key($pdo, $idKey, $idCfg['max'], $idCfg['window']);
            if (!$idState['allowed']) {
                return [
                    'allowed' => false,
                    'scope' => 'id',
                    'retry_after' => $idState['retry_after'],
                    'ids' => [],
                ];
            }
        }

        $insert = $pdo->prepare(
            'INSERT INTO rate_limit_attempts (limit_key, action, attempted_at) VALUES (:limit_key, :action, UTC_TIMESTAMP())'
        );

        $ids = [];
        $insert->execute([
            ':limit_key' => $ipKey,
            ':action' => rg_rate_limit_bucket_action($action, 'ip'),
        ]);
        $ids[] = (int) $pdo->lastInsertId();

        if ($checkId) {
            $insert->execute([
                ':limit_key' => $idKey,
                ':action' => rg_rate_limit_bucket_action($action, 'id'),
            ]);
            $ids[] = (int) $pdo->lastInsertId();
        }

        rg_rate_limit_cleanup_maybe($pdo);

        return ['allowed' => true, 'scope' => '', 'retry_after' => 0, 'ids' => $ids];
    } finally {
        if ($locked) {
            $releaseStmt = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
            $releaseStmt->execute([':name' => $lockName]);
        }
    }
}

/**
 * Remove specific attempt rows reserved by the current request (e.g. successful login).
 *
 * @param list<int> $ids
 */
function rg_rate_limit_release_ids(PDO $pdo, array $ids): void
{
    $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
    if ($cleanIds === []) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $stmt = $pdo->prepare("DELETE FROM rate_limit_attempts WHERE id IN ({$placeholders})");
    $stmt->execute($cleanIds);
}

/**
 * Clear ONLY the identifier+IP bucket (never clears the IP-wide bucket).
 */
function rg_rate_limit_clear(string $action, string $identifier, string $scope = 'id'): void
{
    if ($scope === 'ip') {
        return; // Safety guard: IP-wide buckets are never cleared by application success paths.
    }
    $pdo = Database::connection();
    $stmt = $pdo->prepare('DELETE FROM rate_limit_attempts WHERE limit_key = :limit_key');
    $stmt->execute([':limit_key' => rg_rate_limit_key($action, $identifier, 'id')]);
}

function rg_rate_limit_send_429(int $retryAfter, string $action, string $scope, ?string $customMessage = null): never
{
    $retryAfter = max(1, $retryAfter);
    $minutes = (int) ceil($retryAfter / 60);
    if (!headers_sent()) {
        header('Retry-After: ' . $retryAfter);
    }
    rg_log('security', 'Rate limit exceeded', [
        'action' => $action,
        'scope' => $scope,
        'retry_after' => $retryAfter,
    ]);
    rg_json_error(
        429,
        $customMessage ?? sprintf('Too many attempts. Please try again in about %d minute%s.', max(1, $minutes), $minutes === 1 ? '' : 's'),
        [],
        'rate_limited'
    );
}

function rg_rate_limit_guard_consume(PDO $pdo, string $action, string $identifier = '', ?string $customMessage = null): array
{
    $result = rg_rate_limit_consume($pdo, $action, $identifier);
    if (!$result['allowed']) {
        rg_rate_limit_send_429($result['retry_after'], $action, $result['scope'], $customMessage);
    }
    return $result['ids'];
}
