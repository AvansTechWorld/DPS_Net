<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
require_post('index.php?tab=triage');
require_csrf();

$pdo       = db();
$report_id = (int)($_POST['report_id'] ?? 0);
$action    = (string)($_POST['action'] ?? '');
$now       = now_dt();

if (!in_array($action, ['under_review', 'note', 'dismiss'], true)) {
    flash_set('Unrecognised action.', 'error');
    redirect('index.php?tab=triage');
}

$report = db_one('SELECT * FROM reports WHERE id = ?', [$report_id]);
if (!$report) {
    flash_set('That report could not be found.', 'error');
    redirect('index.php?tab=triage');
}

if ($action === 'under_review') {
    if ($report['status'] !== 'Submitted') {
        flash_set('That report has already moved past triage.', 'error');
        redirect('index.php?tab=triage');
    }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE reports SET status='Under Review', updated_at=? WHERE id=?")->execute([$now, $report_id]);
    $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                   VALUES (?,?,'analyst','Marked Under Review',NULL,?)")->execute([$report_id, 'Triage Officer', $now]);

    $target = db_one('SELECT * FROM targets WHERE target = ?', [$report['target']]);
    if ($target && report_status_rank($target['status']) < report_status_rank('Under Review')) {
        $pdo->prepare("UPDATE targets SET status='Under Review', last_seen=? WHERE target=?")
            ->execute([$now, $report['target']]);
    }
    $pdo->commit();
    flash_set('Report ' . ($report['reference'] ?: report_reference($report_id)) . ' marked Under Review.', 'success');

} elseif ($action === 'note') {
    $note = trim((string)($_POST['note'] ?? ''));
    if ($note === '') {
        flash_set('The note was empty, so nothing was saved.', 'error');
    } else {
        $note = str_cut($note, MAX_NOTE_LEN);
        $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                       VALUES (?,?,'analyst','Note added',?,?)")->execute([$report_id, $u['name'], $note, $now]);
        flash_set('Note added to the audit trail.', 'success');
    }

} elseif ($action === 'dismiss') {
    if ($report['status'] === 'Closed') {
        flash_set('That report is already closed.', 'error');
        redirect('index.php?tab=triage');
    }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE reports SET status='Closed', updated_at=?, closed_at=?, outcome='not_actionable' WHERE id=?")->execute([$now, $now, $report_id]);
    $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                   VALUES (?,?,'analyst','Dismissed',?,?)")
        ->execute([$report_id, 'Triage Officer',
            'Reviewed by a Triage Officer. There was not enough information to take further action right now -- this does not mean the report was ignored, and it can be reopened if more evidence comes in.',
            $now]);
    $pdo->commit();
    flash_set('Report dismissed and closed.', 'success');
}

redirect('index.php?tab=triage');
