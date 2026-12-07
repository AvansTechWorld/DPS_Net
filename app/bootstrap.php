<?php
// ============================================================
// Every request enters through here. Loading order matters:
// config, helpers, security, database, then the request context.
// ============================================================

define('DPS_NET', true);

require_once __DIR__ . '/config.php';

// ---------------------------------------------------------
// Error handling: never print a stack trace to a visitor. v1
// echoed raw exception messages straight into the page.
// ---------------------------------------------------------
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('CRITICAL unhandled ' . get_class($e) . ': ' . $e->getMessage()
                . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }
    if (APP_DEBUG) {
        echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
        exit;
    }
    if (function_exists('render_error_page')) {
        render_error_page('Something went wrong',
            'The request could not be completed. The problem has been logged for the operations team.', 500);
    }
    http_response_code(500);
    exit('Internal error');
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

require_once __DIR__ . '/client_config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/hooks.php';
require_once __DIR__ . '/i18n.php';

// Load client configuration (branding, locale, features, etc.)
load_client_config();

// Initialize i18n
i18n_init(client_config('locale.language', 'en'));

start_secure_session();
send_security_headers();
ensure_database_ready();

do_action('app_booted');
