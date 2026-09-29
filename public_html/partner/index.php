<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('partner');

$accent = 'partner';
$role_label = 'Containment Partner';
$active_tab = $_GET['tab'] ?? 'queue';
if (!in_array($active_tab, ['queue', 'history'], true)) $active_tab = 'queue';

$nav_items = [
    ['key' => 'queue',   'label' => 'Case Queue',    'url' => 'index.php?tab=queue',   'icon' => 'queue'],
    ['key' => 'history', 'label' => 'Action History', 'url' => 'index.php?tab=history', 'icon' => 'history'],
];
$page_title = 'DPS Net — Partner Portal';
require APP_ROOT . '/app/views/header.php';
?>

<?php if ($active_tab === 'queue'): ?>

    <div class="page-head"><h2>Case Queue</h2>
        <p class="page-sub">Cases escalated to <?= h($u['org']) ?>. You see the target and the reason only —
        never the reporter's identity or their report text.</p></div>
    <?php
    // Every query is scoped to the signed-in partner's own organisation.
    $cases = db_all("SELECT * FROM escalations WHERE partner_org = ?
                     ORDER BY CASE status WHEN 'Received' THEN 0 WHEN 'Under Investigation' THEN 1 ELSE 2 END,
                              created_at ASC", [$u['org']]);
    ?>
    <?php if (!$cases): ?>
        <div class="panel"><div class="tab-empty">No cases have been escalated to your organisation.</div></div>
    <?php else: ?>
        <div class="panel"><div class="table-scroll">
        <table class="card-table">
            <thead><tr><th scope="col">Ref</th><th scope="col">Target</th><th scope="col">Raised</th>
                <th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($cases as $c): $cid = (int)$c['id']; ?>
                <tr>
                    <td class="mono-cell" data-label="Ref"><?= h($c['reference'] ?: escalation_reference($cid)) ?></td>
                    <td class="mono-cell card-title-cell"><?= h(display_target($c['target'])) ?></td>
                    <td data-label="Raised"><?= h(fmt_date($c['created_at'])) ?></td>
                    <td data-label="Status"><span class="badge <?= badge_class($c['status']) ?>"><?= h($c['status']) ?></span></td>
                    <td class="card-actions-cell"><button type="button" class="btn btn-default btn-sm" data-expand-toggle="case-<?= $cid ?>">Open</button></td>
                </tr>
                <tr class="expand-panel-row"><td colspan="5" style="padding:0;border-bottom:none;">
                    <div class="expand-panel" id="case-<?= $cid ?>">
                        <div class="expand-label">Reason for escalation</div>
                        <p style="margin:0 0 14px;"><?= nl2br(h($c['reason'])) ?></p>

                        <form method="post" action="update_status.php" class="inline-form">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="escalation_id" value="<?= $cid ?>">
                            <label for="st-<?= $cid ?>" class="inline-label">Update status</label>
                            <select id="st-<?= $cid ?>" name="status">
                                <?php foreach (['Received','Under Investigation','Blocked/Suspended','Resolved','Rejected'] as $s): ?>
                                    <option <?= $c['status'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-default btn-sm">Save</button>
                        </form>
                        <p class="meta-line" style="margin-top:10px;">
                            Marking a case <strong>Blocked/Suspended</strong> or <strong>Resolved</strong> closes the
                            underlying citizen reports and tells the people who filed them that action was taken.
                        </p>

                        <div class="expand-label" style="margin-top:14px;">Audit trail</div>
                        <div class="timeline">
                        <?php foreach (db_all('SELECT * FROM escalation_audit WHERE escalation_id=? ORDER BY created_at ASC, id ASC', [$cid]) as $a): ?>
                            <div class="timeline-item">
                                <div class="t-action"><?= h($a['action']) ?></div>
                                <div class="t-meta"><?= h(fmt_date($a['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div></div>
    <?php endif; ?>

<?php else: ?>

    <div class="page-head"><h2>Action History</h2>
        <p class="page-sub">Every status change made by your organisation.</p></div>
    <?php
    $log = db_all("SELECT l.*, e.reference, e.target FROM partner_action_log l
                   JOIN escalations e ON e.id = l.escalation_id
                   WHERE e.partner_org = ? ORDER BY l.created_at DESC", [$u['org']]);
    ?>
    <?php if (!$log): ?>
        <div class="panel"><div class="tab-empty">No actions recorded yet.</div></div>
    <?php else: ?>
        <div class="panel"><div class="table-scroll">
        <table class="card-table">
            <thead><tr><th scope="col">When</th><th scope="col">Ref</th><th scope="col">Target</th>
                <th scope="col">From</th><th scope="col">To</th></tr></thead>
            <tbody>
            <?php foreach ($log as $l): ?>
                <tr><td data-label="When"><?= h(fmt_date($l['created_at'])) ?></td>
                    <td class="mono-cell card-title-cell"><?= h($l['reference'] ?: escalation_reference($l['escalation_id'])) ?></td>
                    <td class="mono-cell" data-label="Target"><?= h(display_target($l['target'])) ?></td>
                    <td data-label="From"><span class="badge <?= badge_class($l['old_status']) ?>"><?= h($l['old_status']) ?></span></td>
                    <td data-label="To"><span class="badge <?= badge_class($l['new_status']) ?>"><?= h($l['new_status']) ?></span></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div></div>
    <?php endif; ?>

<?php endif; ?>

<?php require APP_ROOT . '/app/views/footer.php'; ?>
