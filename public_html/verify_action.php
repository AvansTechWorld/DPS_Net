<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$wants_json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
           || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

function respond($ok, $payload, $wants_json, $role = '') {
    if ($wants_json) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['ok' => $ok], $payload));
        exit;
    }
    // Progressive enhancement: the same handler works with JavaScript
    // disabled, which v1 could not do.
    if ($ok) redirect($payload['redirect']);
    flash_set($payload['error'], 'error');
    redirect('verify.php?role=' . urlencode($role));
}

require_post('index.php');

if (!csrf_valid()) {
    log_security_event('csrf_rejected', 'warning', null, 'verify_action.php');
    respond(false, ['error' => 'Your session expired. Please reload the page and try again.'], $wants_json, $_POST['role'] ?? '');
}

$role = $_POST['role'] ?? '';
[$ok, $result] = verify_identity($_POST['national_id'] ?? '', $role);

if (!$ok) {
    respond(false, ['error' => $result], $wants_json, $role);
}

sign_in($result);

respond(true, [
    'name'        => $result['full_name'],
    'national_id' => $result['national_id'],
    'role_label'  => role_label($result['role']),
    'redirect'    => portal_home($result['role']),
], $wants_json);
