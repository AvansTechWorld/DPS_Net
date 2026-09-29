<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json');

$checks = [];
$healthy = true;

// Checked by name, not by count. A count threshold still passes if a
// migration renames or drops one of the tables the app actually
// depends on and happens to add a different one in the same release --
// the number stays the same while the thing the number was supposed to
// guarantee is gone. Every table a request path in this app queries
// belongs in this list.
$required_tables = [
    'sevis_directory', 'reports', 'report_audit', 'targets',
    'escalations', 'escalation_audit', 'partner_action_log',
    'referrals', 'security_events', 'rate_limits',
];
try {
    $present = array_column(
        db_all("SELECT name FROM sqlite_master WHERE type='table'"), 'name'
    );
    $missing = array_values(array_diff($required_tables, $present));
    $checks['database'] = [
        'status' => $missing ? 'degraded' : 'ok',
        'tables' => count($present),
        'missing' => $missing,
    ];
    if ($missing) $healthy = false;
} catch (Throwable $e) {
    $checks['database'] = ['status' => 'fail'];
    $healthy = false;
}

$checks['storage_writable'] = ['status' => is_writable(STORAGE_DIR) ? 'ok' : 'fail'];
if (!is_writable(STORAGE_DIR)) $healthy = false;

$checks['pdo_sqlite'] = ['status' => extension_loaded('pdo_sqlite') ? 'ok' : 'fail'];
$checks['mbstring']   = ['status' => extension_loaded('mbstring') ? 'ok' : 'absent (optional)'];

http_response_code($healthy ? 200 : 503);
echo json_encode([
    'service'   => APP_NAME,
    'version'   => APP_VERSION,
    'status'    => $healthy ? 'healthy' : 'unhealthy',
    'php'       => PHP_VERSION,
    'timestamp' => now_dt(),
    'checks'    => $checks,
], JSON_PRETTY_PRINT);
