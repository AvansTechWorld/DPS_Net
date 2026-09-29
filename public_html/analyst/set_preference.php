<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
require_post();
require_csrf();

header('Content-Type: application/json');

$key   = (string)($_POST['key'] ?? '');
$value = (string)($_POST['value'] ?? '');

// Allow-list rather than storing anything a client sends -- this
// table is reachable from JS, so it gets the same discipline as any
// other write endpoint even though the payload looks harmless.
$allowed = [
    'density' => ['comfortable', 'compact'],
];

if (!isset($allowed[$key]) || !in_array($value, $allowed[$key], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Unrecognised preference or value.']);
    exit;
}

set_preference($u['national_id'], $key, $value);
echo json_encode(['ok' => true]);
