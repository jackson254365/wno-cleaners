<?php
/**
 * Bootstrap: loaded first by every page.
 * Loads configuration, starts a hardened session and includes the function libraries.
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', __DIR__);
define('STORAGE_PATH', ROOT_PATH . '/storage');

require_once SRC_PATH . '/lib/config.php';
require_once SRC_PATH . '/lib/helpers.php';
require_once SRC_PATH . '/lib/db.php';
require_once SRC_PATH . '/lib/session.php';
require_once SRC_PATH . '/lib/validation.php';
require_once SRC_PATH . '/lib/auth.php';
require_once SRC_PATH . '/lib/icons.php';
require_once SRC_PATH . '/lib/locations.php';
require_once SRC_PATH . '/lib/catalog.php';
require_once SRC_PATH . '/lib/requests.php';
require_once SRC_PATH . '/lib/orders.php';
require_once SRC_PATH . '/lib/mpesa.php';
require_once SRC_PATH . '/lib/reports.php';
require_once SRC_PATH . '/lib/source_viewer.php';
require_once SRC_PATH . '/views/layout.php';
require_once SRC_PATH . '/views/admin_layout.php';

load_env(ROOT_PATH . '/.env');
date_default_timezone_set((string) env('APP_TIMEZONE', 'Africa/Nairobi'));

if (env('APP_ENV', 'production') === 'local') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    if (env('LOG_TO_STDERR', '') !== '1') {
        ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
    }
}

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_secure_session();
}
