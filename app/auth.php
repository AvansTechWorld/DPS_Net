<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_signed_in() {
    return !empty($_SESSION['user']);
}

// Path back to the web root from wherever this is included.
function base_path() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return preg_match('#/(citizen|analyst|partner)/#', $script) ? '../' : '';
}

function portal_home($role) {
    $map = [
        'citizen' => 'citizen/index.php',
        'analyst' => 'analyst/index.php',
        'partner' => 'partner/index.php',
    ];
    return $map[$role] ?? 'index.php';
}

function role_label($role) {
    $map = [
        'citizen' => 'Public User',
        'analyst' => 'Triage Officer',
        'partner' => 'Containment Partner',
    ];
    return $map[$role] ?? 'Unknown';
}

// ---------------------------------------------------------
// Single gate for role enforcement. Every protected page and
// every POST handler calls this; nothing checks roles by hand.
// A refused request is logged, not silently redirected, so
// authorisation failures are visible in the security log.
// ---------------------------------------------------------
function require_role($role) {
    $u = current_user();

    if (!$u) {
        log_security_event('access_denied_anonymous', 'info', null,
            'Requested ' . ($_SERVER['SCRIPT_NAME'] ?? '?') . ' without a session');
        redirect(base_path() . 'index.php');
    }

    if ($u['role'] !== $role) {
        log_security_event('access_denied_role', 'warning', $u['national_id'],
            'Role ' . $u['role'] . ' requested ' . ($_SERVER['SCRIPT_NAME'] ?? '?')
            . ' which requires ' . $role);
        flash_set('That area belongs to a different portal. You have been returned to your own.', 'error');
        redirect(base_path() . portal_home($u['role']));
    }

    return $u;
}

// Handlers that must only ever run on POST.
function require_post($fallback = 'index.php') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect($fallback);
    }
}

// ---------------------------------------------------------
// Verify a national ID against the SevisPass directory.
// Returns [ok, user|error].
// ---------------------------------------------------------
function verify_identity($national_id, $role) {
    $national_id = strtoupper(trim((string)$national_id));

    // Only FAILED attempts consume the budget. Penalising successful
    // sign-ins would lock out a busy triage desk for no security gain.
    $bucket = 'login-fail|' . $role . '|' . ip_hash();
    if (!rate_limit_check($bucket, RATE_LOGIN_MAX, RATE_LOGIN_WINDOW)) {
        log_security_event('login_rate_limited', 'warning', $national_id,
            'Too many failed verification attempts for the ' . $role . ' portal');
        return [false, 'Too many verification attempts. Please wait a few minutes and try again.'];
    }

    if (!in_array($role, ['citizen', 'analyst', 'partner'], true) || $national_id === '') {
        return [false, 'Please enter a National ID number to continue.'];
    }

    $penalise = function () use ($bucket) {
        rate_limit_hit($bucket, RATE_LOGIN_MAX, RATE_LOGIN_WINDOW);
    };

    $row = db_one('SELECT * FROM sevis_directory WHERE national_id = ? AND role = ?',
                  [$national_id, $role]);

    if (!$row) {
        $penalise();
        log_security_event('login_failed', 'info', $national_id,
            'No directory match for the ' . role_label($role) . ' portal');
        // Deliberately identical wording whether the ID is unknown or
        // simply belongs to another role, so the response cannot be
        // used to enumerate valid national IDs.
        return [false, 'We could not verify that National ID for the ' . role_label($role)
                       . ' portal. Check the number and try again.'];
    }

    if ((int)$row['active'] !== 1) {
        $penalise();
        log_security_event('login_inactive', 'warning', $national_id, 'Deactivated account');
        return [false, 'This SevisPass account is not active. Contact your administrator.'];
    }

    rate_limit_clear($bucket);   // clean slate after a genuine sign-in
    return [true, $row];
}

function sign_in($row) {
    // Defeats session fixation: any identifier observed before
    // verification is useless afterwards.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'national_id' => $row['national_id'],
        'name'        => $row['full_name'],
        'role'        => $row['role'],
        'org'         => $row['org'],
    ];
    $_SESSION['auth_started_at'] = time();
    $_SESSION['last_seen_at']    = time();
    unset($_SESSION['csrf_token']);   // fresh token for the new session

    log_security_event('login_success', 'info', $row['national_id'],
        role_label($row['role']) . ' signed in');
}
