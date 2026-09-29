<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
require_post('index.php?tab=escalations');
require_csrf();

// The only path back from a partner's Blocked/Suspended call. Resolved
// and Rejected stay terminal here on purpose: Resolved means the partner
// actually contained the target and undoing that needs a fresh reason
// from the partner side, not a one-click reversal, and Rejected already
// has its own way forward (escalate the target to a different partner
// rather than re-litigate the same one).
$pdo           = db();
$escalation_id = (int)($_POST['escalation_id'] ?? 0);
$reason        = trim((string)($_POST['reason'] ?? ''));

if ($reason === '') {
    flash_set('Say why this case is being reopened before continuing.', 'error');
    redirect('index.php?tab=escalations');
}
$reason = str_cut($reason, MAX_REASON_LEN);

$case = db_one('SELECT * FROM escalations WHERE id = ?', [$escalation_id]);
if (!$case) {
    flash_set('That case could not be found.', 'error');
    redirect('index.php?tab=escalations');
}
if ($case['status'] !== 'Blocked/Suspended') {
    flash_set('Only a case marked Blocked/Suspended can be reopened here.', 'error');
    redirect('index.php?tab=escalations');
}

$now = now_dt();

$pdo->exec('BEGIN IMMEDIATE');
try {
    $locked = db_one('SELECT status FROM escalations WHERE id = ?', [$escalation_id]);
    if (!$locked || $locked['status'] !== 'Blocked/Suspended') {
        $pdo->exec('ROLLBACK');
        flash_set('This case changed status before the reopen went through. Refresh and check its state.', 'error');
        redirect('index.php?tab=escalations');
    }

    $pdo->prepare('UPDATE escalations SET status=?, updated_at=? WHERE id=?')
        ->execute(['Under Investigation', $now, $escalation_id]);
    $pdo->prepare('INSERT INTO escalation_audit (escalation_id, actor, action, created_at) VALUES (?,?,?,?)')
        ->execute([$escalation_id, $u['name'],
            'Reopened by ' . $u['name'] . ' (' . $reason . ')', $now]);

    // Only undo the closure that THIS block caused. If the target was
    // never closed (e.g. a report came in and reopened it already, or
    // another escalation resolved it in the meantime), leave it alone --
    // reopening this case should never downgrade a target that's in a
    // better state than "closed because of this specific block."
    $target = db_one('SELECT * FROM targets WHERE target = ?', [$case['target']]);
    if ($target && $target['status'] === 'Closed') {
        $pdo->prepare("UPDATE targets SET status='Under Review', last_seen=? WHERE target=?")
            ->execute([$now, $case['target']]);
        foreach (db_all("SELECT id FROM reports WHERE target=? AND status='Closed'", [$case['target']]) as $r) {
            // Clear closed_at along with the status -- a reopened report
            // is no longer "closed", so it must drop out of the
            // retention sweep's window until it closes again for real.
            $pdo->prepare("UPDATE reports SET status='Under Review', updated_at=?, closed_at=NULL, outcome=NULL WHERE id=?")
                ->execute([$now, $r['id']]);
            $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                           VALUES (?,?,'analyst','Reopened',?,?)")
                ->execute([$r['id'], 'Triage Officer',
                    'Escalation ' . ($case['reference'] ?: escalation_reference($escalation_id))
                    . ' was reopened: ' . $reason, $now]);
        }
    }

    $pdo->exec('COMMIT');
} catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }

$ref = $case['reference'] ?: escalation_reference($escalation_id);
app_log('INFO ' . $ref . ' reopened by ' . $u['national_id']);
flash_set('Case ' . $ref . ' reopened and returned to ' . $case['partner_org'] . ' as Under Investigation.', 'success');
redirect('index.php?tab=escalations');
