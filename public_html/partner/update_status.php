<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('partner');
require_post('index.php?tab=queue');
require_csrf();

$pdo           = db();
$escalation_id = (int)($_POST['escalation_id'] ?? 0);
$new_status    = (string)($_POST['status'] ?? '');
$valid = ['Received', 'Under Investigation', 'Blocked/Suspended', 'Resolved', 'Rejected'];

if (!in_array($new_status, $valid, true)) {
    flash_set('Invalid status.', 'error');
    redirect('index.php?tab=queue');
}

// Scoped by partner_org, so one partner can never touch another
// partner's case even by guessing the identifier (IDOR defence).
$case = db_one('SELECT * FROM escalations WHERE id = ? AND partner_org = ?', [$escalation_id, $u['org']]);
if (!$case) {
    log_security_event('idor_attempt', 'warning', $u['national_id'],
        'Tried to update escalation ' . $escalation_id . ' not owned by ' . $u['org']);
    flash_set('That case could not be found in your queue.', 'error');
    redirect('index.php?tab=queue');
}

if ($case['status'] === $new_status) redirect('index.php?tab=queue');

// A case that already reached a terminal outcome is not reopened here;
// that would silently reverse a closure the citizen has already been told about.
if (escalation_is_terminal($case['status'])) {
    flash_set('This case is already closed out. Ask a Triage Officer to raise a new escalation if needed.', 'error');
    redirect('index.php?tab=queue');
}

$now = now_dt();
$old = $case['status'];

// BEGIN IMMEDIATE takes the write lock up front instead of on first
// write, so a second request racing this one blocks here rather than
// interleaving with it. Without this, two rapid updates could both
// pass the terminal-state check above before either had written
// anything, and both apply -- e.g. one partner double-clicking
// "Resolved" then "Rejected" and leaving the case in whichever state
// happened to commit last, with an audit trail that doesn't explain
// why. The terminal check is repeated after the lock is held because
// the first check (above) ran before this request had any lock at
// all and so tells us nothing about what the other request may have
// just committed.
// Raw BEGIN IMMEDIATE / COMMIT / ROLLBACK on purpose: PDO's own
// beginTransaction() issues a DEFERRED transaction on the sqlite
// driver, which only takes a lock at the first write -- too late to
// close the race this is here for. PDO's commit()/rollBack() require
// a transaction that PDO itself opened, so once we open it manually
// we close it manually too, all the way through this block.
$pdo->exec('BEGIN IMMEDIATE');
try {
    $locked = db_one('SELECT status FROM escalations WHERE id = ?', [$escalation_id]);
    if (!$locked || escalation_is_terminal($locked['status']) || $locked['status'] !== $old) {
        $pdo->exec('ROLLBACK');
        flash_set('This case was just updated by someone else. Refresh and try again.', 'error');
        redirect('index.php?tab=queue');
    }
    $pdo->prepare('UPDATE escalations SET status=?, updated_at=? WHERE id=?')->execute([$new_status, $now, $escalation_id]);
    $pdo->prepare('INSERT INTO escalation_audit (escalation_id, actor, action, created_at) VALUES (?,?,?,?)')
        ->execute([$escalation_id, $u['name'], 'Status changed to ' . $new_status . ' by ' . $u['name'], $now]);
    $pdo->prepare('INSERT INTO partner_action_log (partner_id, escalation_id, old_status, new_status, created_at) VALUES (?,?,?,?,?)')
        ->execute([$u['national_id'], $escalation_id, $old, $new_status, $now]);

    // Close the loop back to the citizen only once the case was actually
    // resolved. A rejected escalation must not be presented -- to the
    // citizen or on the public registry lookup -- as if it were closed:
    // nothing was contained, and a Triage Officer may still escalate the
    // same target to a different partner.
    if (escalation_is_resolved($new_status)) {
        // Two real outcomes get collapsed into one internal 'Closed'
        // status on purpose (see the migration comment in db.php) --
        // but the citizen is told which one actually happened, not just
        // that the case is "Closed". Blocked/Suspended is a concrete,
        // verifiable action; a generic Resolved is a real outcome too
        // but a different, weaker claim, so it gets different wording.
        if ($new_status === 'Blocked/Suspended') {
            $outcome = 'action_taken';
            $note = 'Containment Partner (' . $u['org'] . ') blocked or suspended this number/account following your report. '
                  . 'It should no longer be able to reach people the way it reached you.';
        } else {
            $outcome = 'resolved';
            $note = 'Containment Partner (' . $u['org'] . ') investigated this case and resolved it. '
                  . 'No further action is needed from you.';
        }
        $pdo->prepare("UPDATE targets SET status='Closed', last_seen=? WHERE target=?")->execute([$now, $case['target']]);
        foreach (db_all("SELECT id FROM reports WHERE target=? AND status!='Closed'", [$case['target']]) as $r) {
            $pdo->prepare("UPDATE reports SET status='Closed', updated_at=?, closed_at=?, outcome=? WHERE id=?")->execute([$now, $now, $outcome, $r['id']]);
            $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                           VALUES (?,?,'partner','Case closed',?,?)")
                ->execute([$r['id'], 'Containment Partner (' . $u['org'] . ')', $note, $now]);
        }
    } elseif ($new_status === 'Rejected') {
        $note = 'Containment Partner (' . $u['org'] . ') reviewed this case and could not take action on it directly. '
              . 'This does not close your report -- a Triage Officer can still refer it elsewhere.';
        foreach (db_all("SELECT id FROM reports WHERE target=? AND status!='Closed'", [$case['target']]) as $r) {
            $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                           VALUES (?,?,'partner','Escalation declined',?,?)")
                ->execute([$r['id'], 'Containment Partner (' . $u['org'] . ')', $note, $now]);
        }
    }
    $pdo->exec('COMMIT');
} catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }

$ref = $case['reference'] ?: escalation_reference($escalation_id);
app_log('INFO ' . $ref . ' ' . $old . ' -> ' . $new_status . ' by ' . $u['org']);
flash_set('Case ' . $ref . ' updated to ' . $new_status . '.', 'success');
redirect('index.php?tab=queue');
