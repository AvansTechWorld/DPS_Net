<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
require_post('index.php?tab=registry');
require_csrf();

$target = normalize_target(trim((string)($_POST['target'] ?? '')));
$agency = trim((string)($_POST['agency'] ?? ''));
$note   = str_cut(trim((string)($_POST['reference_note'] ?? '')), MAX_NOTE_LEN);

if ($target === '' || !in_array($agency, referral_agencies(), true)) {
    flash_set('Could not log the referral — check the target and agency.', 'error');
    redirect('index.php?tab=registry');
}
if (!db_one('SELECT target FROM targets WHERE target = ?', [$target])) {
    flash_set('That target is not in the registry.', 'error');
    redirect('index.php?tab=registry');
}

db()->prepare('INSERT INTO referrals (target, agency, analyst_id, analyst_name, reference_note, created_at)
               VALUES (?,?,?,?,?,?)')
    ->execute([$target, $agency, $u['national_id'], $u['name'], $note !== '' ? $note : null, now_dt()]);

app_log('INFO referral target=' . $target . ' agency=' . $agency);
flash_set('Referred ' . display_target($target) . ' to ' . $agency
          . '. This is a record for the audit trail — for anything urgent, contact the agency directly.', 'success');
redirect('index.php?tab=referrals');
