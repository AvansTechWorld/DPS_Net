<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

// Sign-out is a state change, so it is POST + CSRF protected. A GET
// link (as in v1) can be triggered by any third-party page.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !csrf_valid()) {
    redirect(is_signed_in() ? portal_home(current_user()['role']) : 'index.php');
}

$who = current_user()['national_id'] ?? null;
destroy_session();
start_secure_session();
log_security_event('logout', 'info', $who, 'Signed out');
flash_set('You have been signed out.', 'success');
redirect('index.php');
