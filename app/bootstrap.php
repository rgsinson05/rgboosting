<?php

declare(strict_types=1);

/**
 * RG Boosting — application bootstrap.
 * Loaded by every public entry point. Keeps private logic under app/.
 */

define('RG_ROOT', dirname(__DIR__));
define('RG_APP', __DIR__);

require_once RG_APP . '/env.php';
rg_load_env(RG_ROOT . '/.env');

// Standardize PHP runtime timestamps to UTC. Convert to APP_TIMEZONE only for display.
date_default_timezone_set('UTC');

/**
 * Disable PHP version exposure where the SAPI permits runtime overrides.
 */
@ini_set('expose_php', '0');

/**
 * Application logging & error handling:
 * - Never leak raw errors or stack traces to users in production.
 * - Write errors to a log file outside the public web root.
 */
$appEnv = strtolower((string) rg_env('APP_ENV', 'local'));
$appDebug = rg_env_bool('APP_DEBUG', false) && $appEnv !== 'production';

ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$configuredLogPath = rg_env('APP_LOG_PATH', null);
$defaultLogDir = RG_ROOT . DIRECTORY_SEPARATOR . 'logs';
$logFile = ($configuredLogPath !== null && trim($configuredLogPath) !== '')
    ? trim($configuredLogPath)
    : $defaultLogDir . DIRECTORY_SEPARATOR . 'app.log';

$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logFile);
}

if (!defined('RG_ENV_LOADED')) {
    define('RG_ENV_LOADED', true);
}

require_once RG_APP . '/helpers.php';
require_once RG_APP . '/db.php';
require_once RG_APP . '/session.php';
require_once RG_APP . '/csrf.php';
require_once RG_APP . '/rate_limit.php';
require_once RG_APP . '/auth.php';
require_once RG_APP . '/validation.php';

// Safe global exception handler to prevent sensitive stack trace disclosure.
set_exception_handler(static function (Throwable $e) use ($appDebug): void {
    rg_log('error', 'Uncaught exception', [
        'type' => $e::class,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
    ]);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Fatal error: ' . ($appDebug ? $e->getMessage() : 'Internal server error.') . PHP_EOL);
        exit(1);
    }

    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $isApi = is_string($requestPath) && str_starts_with($requestPath, '/api/');

    if (!headers_sent()) {
        http_response_code(500);
        rg_send_security_headers($isApi);
    }

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'code' => 'server_error',
            'message' => $appDebug ? $e->getMessage() : 'An unexpected error occurred. Please try again later.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Server Error</title></head>';
        echo '<body><h1>500 — Internal Server Error</h1><p>' . rg_e($appDebug ? $e->getMessage() : 'Something went wrong. Please try again later.') . '</p></body></html>';
    }
    exit(1);
});

// Send baseline security headers for HTTP requests (API vs HTML).
if (PHP_SAPI !== 'cli') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $isApiRequest = is_string($requestPath) && str_starts_with($requestPath, '/api/');
    rg_send_security_headers($isApiRequest);
}
