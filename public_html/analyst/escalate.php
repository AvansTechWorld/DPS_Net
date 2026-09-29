<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
require_post('index.php?tab=registry');
require_csrf();

$pdo         = db();
$target      = normalize_target(trim((string)($_POST['target'] ?? '')));
$partner_org = trim((string)($_POST['partner_org'] ?? ''));
$reason      = trim((string)($_POST['reason'] ?? ''));

if ($target === '' || $reason === '' || !in_array($partner_org, partner_orgs(), true)) {
    flash_set('Choose a partner and give a reason before escalating.', 'error');
    redirect('index.php?tab=registry');
}
$reason = str_cut($reason, MAX_REASON_LEN);

$t = db_one('SELECT * FROM targets WHERE target = ?', [$target]);
if (!$t) {
    flash_set('That target is not in the registry.', 'error');
    redirect('index.php?tab=registry');
}
// A target must be reviewed before it can be escalated. v1 relied on the
// button being hidden; the rule is now enforced on the server.
if (report_status_rank($t['status']) < report_status_rank('Under Review')) {
    log_security_event('escalation_blocked', 'warning', $u['national_id'],
        'Attempted to escalate un-reviewed target');
    flash_set('That target has to be marked Under Review before it can be escalated.', 'error');
    redirect('index.php?tab=registry');
}
// Scoped to (target, partner_org): the same partner cannot be asked
// twice about a target they already have open. Different partners are
// deliberately NOT blocked from each other -- a phone number is a
// Digicel problem AND a BSP problem at the same time if it is being
// used both for SIM-swap SMS and for a mobile-money scam, and neither
// partner can act on the other's containment lever. Parallel
// escalation is the containment model, not a bug in it.
if (db_one("SELECT id FROM escalations WHERE target=? AND partner_org=? AND status NOT IN ('Resolved','Rejected')",
           [$target, $partner_org])) {
    flash_set('There is already an open escalation for this target with ' . $partner_org . '.', 'error');
    redirect('index.php?tab=escalations');
}

$now = now_dt();
$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO escalations (target, analyst_id, analyst_name, partner_org, reason, status, created_at, updated_at)
                   VALUES (?,?,?,?,?,\'Received\',?,?)')
        ->execute([$target, $u['national_id'], $u['name'], $partner_org, $reason, $now, $now]);
    $eid = (int)$pdo->lastInsertId();
    $ref = escalation_reference($eid);
    $pdo->prepare('UPDATE escalations SET reference = ? WHERE id = ?')->execute([$ref, $eid]);

    $pdo->prepare('INSERT INTO escalation_audit (escalation_id, actor, action, created_at) VALUES (?,?,?,?)')
        ->execute([$eid, $u['name'], 'Escalated by ' . $u['name'] . ' to ' . $partner_org, $now]);

    $pdo->prepare("UPDATE targets SET status='Escalated', last_seen=? WHERE target=?")->execute([$now, $target]);

    foreach (db_all("SELECT id FROM reports WHERE target=? AND status!='Closed'", [$target]) as $r) {
        $pdo->prepare("UPDATE reports SET status='Escalated', updated_at=? WHERE id=?")->execute([$now, $r['id']]);
        $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                       VALUES (?,?,'analyst','Escalated to partner',?,?)")
            ->execute([$r['id'], 'Triage Officer', 'Escalated to ' . $partner_org, $now]);
    }
    $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); throw $e; }

app_log('INFO escalation ' . $ref . ' target=' . $target . ' partner=' . $partner_org);
flash_set('Escalation ' . $ref . ' sent to ' . $partner_org . '.', 'success');
redirect('index.php?tab=escalations');
