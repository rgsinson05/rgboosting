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

date_default_timezone_set(rg_env('APP_TIMEZONE', 'Asia/Manila'));

/**
 * Application error handling: never leak raw errors to the browser unless
 * APP_DEBUG is explicitly enabled. Errors are written to the server log.
 */
$appDebug = rg_env_bool('APP_DEBUG', false);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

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
