<?php

declare(strict_types=1);

/**
 * RG Boosting — secure PDO connection factory.
 *
 * - Uses prepared statements with native emulation disabled.
 * - Exception-based error handling.
 * - Reads credentials from environment / .env (never from public files).
 * - Never creates or overwrites a database automatically.
 */

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = rg_env('DB_HOST', '127.0.0.1');
        $port = rg_env('DB_PORT', '3306');
        $name = rg_env('DB_NAME', 'rgboosting');
        $user = rg_env('DB_USER', null);
        $pass = rg_env('DB_PASS', null);
        $charset = rg_env('DB_CHARSET', 'utf8mb4');

        if ($user === null || $user === '') {
            throw new RuntimeException('Database configuration is incomplete: DB_USER is not set. Copy .env.example to .env and configure your MySQL credentials.');
        }

        if ($name === null || $name === '' || !preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new RuntimeException('Database configuration is invalid: DB_NAME must be a non-empty alphanumeric identifier.');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        try {
            $pdo = new PDO($dsn, (string) $user, (string) ($pass ?? ''), $options);
            $pdo->exec("SET time_zone = '+08:00'");
        } catch (PDOException $e) {
            rg_log('database', 'Connection failed', ['host' => $host, 'database' => $name, 'error' => $e->getMessage()]);
            throw new RuntimeException('Database connection unavailable. Verify MySQL is running and .env credentials are correct.', 0, $e);
        }

        self::$connection = $pdo;
        return self::$connection;
    }

    public static function isAvailable(): bool
    {
        try {
            self::connection();
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    private function __construct()
    {
    }
}
