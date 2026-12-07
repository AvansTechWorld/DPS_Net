<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');

$what = $_GET['what'] ?? 'registry';
if (!in_array($what, ['registry', 'escalations'], true)) $what = 'registry';

if ($what === 'registry') {
    $rows = db_all('SELECT target_display, target_type, scam_type, status, report_count, risk_score, total_loss, first_seen, last_seen
                    FROM targets ORDER BY risk_score DESC');
    $head = ['Target','Type','Scam type','Status','Reports','Risk score','Total reported loss (K)','First seen','Last seen'];
} else {
    $rows = db_all('SELECT reference, target, partner_org, analyst_name, status, created_at, updated_at
                    FROM escalations ORDER BY created_at DESC');
    $head = ['Reference','Target','Partner','Raised by','Status','Raised','Last updated'];
}

$filename = 'dpsnet-' . $what . '-' . gmdate('Ymd-His') . '.csv';

// Evidence exports are an access to citizen-derived data, so they are
// logged like any other privileged action.
log_security_event('data_export', 'info', $u['national_id'], $what . ' export, ' . count($rows) . ' rows');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fputcsv($out, $head, ',', '"', '');
foreach ($rows as $r) {
    // Guard against CSV formula injection when the file is opened in Excel.
    $safe = array_map(function ($v) {
        $v = (string)$v;
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }, array_values($r));
    fputcsv($out, $safe, ',', '"', '');
}
fclose($out);
