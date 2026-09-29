<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('analyst');
$pdo = db();

$accent = 'analyst';
$role_label = 'Triage Officer';
$tabs = ['overview', 'triage', 'registry', 'escalations', 'referrals', 'security'];
$active_tab = $_GET['tab'] ?? 'overview';
if (!in_array($active_tab, $tabs, true)) $active_tab = 'overview';

$nav_items = [
    ['key' => 'overview',    'label' => 'Overview',      'url' => 'index.php?tab=overview',    'icon' => 'overview'],
    ['key' => 'triage',      'label' => 'Triage Queue',  'url' => 'index.php?tab=triage',      'icon' => 'queue'],
    ['key' => 'registry',    'label' => 'Registry',      'url' => 'index.php?tab=registry',    'icon' => 'registry'],
    ['key' => 'escalations', 'label' => 'Escalations',   'url' => 'index.php?tab=escalations', 'icon' => 'escalations'],
    ['key' => 'referrals',   'label' => 'Agency Referrals', 'url' => 'index.php?tab=referrals', 'icon' => 'referrals'],
    ['key' => 'security',    'label' => 'Security Log',  'url' => 'index.php?tab=security',    'icon' => 'security'],
];
$page_title = 'DPS Net — Triage Portal';
require APP_ROOT . '/app/views/header.php';
?>

<?php if ($active_tab === 'overview'): ?>

    <div class="page-head"><h2>Overview</h2>
        <p class="page-sub">Where the national picture stands right now.</p></div>
    <?php
    $open        = (int)db_val("SELECT COUNT(*) FROM reports WHERE status IN ('Submitted','Under Review')");
    $untriaged   = (int)db_val("SELECT COUNT(*) FROM reports WHERE status = 'Submitted'");
    $active_esc  = (int)db_val("SELECT COUNT(*) FROM escalations WHERE status IN ('Received','Under Investigation')");
    $closed_30   = (int)db_val("SELECT COUNT(*) FROM reports WHERE status='Closed' AND updated_at >= ?", [utc_days_ago(30)]);
    $loss_30     = (float)db_val("SELECT COALESCE(SUM(amount_lost),0) FROM reports WHERE created_at >= ?", [utc_days_ago(30)]);
    $oldest      = db_one("SELECT created_at FROM reports WHERE status='Submitted' ORDER BY created_at ASC LIMIT 1");
    $age_days    = $oldest ? (int)floor((time() - strtotime($oldest['created_at'] . ' UTC')) / 86400) : 0;
    ?>
    <div class="stat-grid">
        <div class="stat-card"><div class="num"><?= $open ?></div><div class="label">Open reports</div></div>
        <div class="stat-card"><div class="num"><?= $untriaged ?></div><div class="label">Awaiting triage</div></div>
        <div class="stat-card"><div class="num"><?= $active_esc ?></div><div class="label">Active escalations</div></div>
        <div class="stat-card"><div class="num"><?= $closed_30 ?></div><div class="label">Closed, last 30 days</div></div>
        <div class="stat-card"><div class="num"><?= h(fmt_kina($loss_30)) ?></div><div class="label">Reported losses, 30 days</div></div>
        <div class="stat-card"><div class="num"><?= $age_days ?>d</div><div class="label">Oldest untriaged report</div></div>
    </div>

    <div class="two-col">
        <div class="panel">
            <h3 class="panel-title">Highest-risk targets</h3>
            <?php $top = db_all("SELECT * FROM targets ORDER BY risk_score DESC, report_count DESC LIMIT 6"); ?>
            <?php if (!$top): ?><div class="tab-empty">Nothing in the registry yet.</div><?php else: ?>
            <table class="compact">
                <thead><tr><th scope="col">Target</th><th scope="col">Reports</th><th scope="col">Risk</th></tr></thead>
                <tbody>
                <?php foreach ($top as $t): ?>
                    <tr><td class="mono-cell"><?= h($t['target_display']) ?></td>
                        <td><?= (int)$t['report_count'] ?></td>
                        <td><span class="badge <?= risk_class((int)$t['risk_score']) ?>"><?= (int)$t['risk_score'] ?> <?= h(risk_band((int)$t['risk_score'])) ?></span></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3 class="panel-title">Reports by scam type, last 90 days</h3>
            <?php
            $by_type = db_all("SELECT scam_type, COUNT(*) c FROM reports
                               WHERE created_at >= ?
                               GROUP BY scam_type ORDER BY c DESC", [utc_days_ago(90)]);
            $max = 0; foreach ($by_type as $b) $max = max($max, (int)$b['c']);
            ?>
            <?php if (!$by_type): ?><div class="tab-empty">No reports in this period.</div><?php else: ?>
                <div class="bar-list">
                <?php foreach ($by_type as $b): ?>
                    <div class="bar-row">
                        <div class="bar-label"><?= h($b['scam_type']) ?></div>
                        <div class="bar-track"><div class="bar-fill pct-<?= $max ? (int)round((int)$b['c'] / $max * 100) : 0 ?>"></div></div>
                        <div class="bar-value"><?= (int)$b['c'] ?></div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($active_tab === 'triage'): ?>

    <div class="page-head"><h2>Triage Queue</h2>
        <p class="page-sub">Ordered by risk score, so corroborated and high-loss reports surface first.</p></div>
    <?php
    $reports = db_all("SELECT r.*, t.report_count, t.risk_score AS target_risk
                       FROM reports r LEFT JOIN targets t ON t.target = r.target
                       WHERE r.status = 'Submitted'
                       ORDER BY COALESCE(t.risk_score, r.risk_score) DESC, r.created_at ASC");
    ?>
    <?php if (!$reports): ?>
        <div class="panel"><div class="tab-empty">No new reports waiting for triage.</div></div>
    <?php else: ?>
        <div class="panel">
        <div class="table-scroll">
        <table class="card-table">
            <thead><tr>
                <th scope="col">Ref</th><th scope="col">Target</th><th scope="col">Type</th>
                <th scope="col">Reports</th><th scope="col">Risk</th><th scope="col">Submitted</th><th scope="col"><span class="sr-only">Actions</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($reports as $r): $rid = (int)$r['id']; ?>
                <tr>
                    <td class="mono-cell" data-label="Ref"><?= h($r['reference'] ?: report_reference($rid)) ?></td>
                    <td class="mono-cell card-title-cell"><?= h($r['target_display']) ?></td>
                    <td data-label="Type"><?= h($r['scam_type']) ?></td>
                    <td data-label="Reports"><?= (int)($r['report_count'] ?? 1) ?></td>
                    <td data-label="Risk"><span class="badge <?= risk_class((int)($r['target_risk'] ?? $r['risk_score'])) ?>"><?= (int)($r['target_risk'] ?? $r['risk_score']) ?></span></td>
                    <td data-label="Submitted"><?= h(fmt_date($r['created_at'])) ?></td>
                    <td class="card-actions-cell">
                        <div class="action-menu">
                            <button type="button" class="action-menu-btn" data-menu-toggle="menu-<?= $rid ?>">Actions &#9662;</button>
                            <div class="action-menu-list" id="menu-<?= $rid ?>">
                                <form method="post" action="triage_action.php">
                                    <input type="hidden" name="report_id" value="<?= $rid ?>">
                                    <input type="hidden" name="action" value="under_review">
                                    <?php csrf_field(); ?>
                                    <button type="submit">Mark Under Review</button>
                                </form>
                                <a href="#" data-menu-toggle="menu-<?= $rid ?>" data-expand-toggle="detail-<?= $rid ?>">View &amp; add note</a>
                                <form method="post" action="triage_action.php" data-confirm="Dismiss this report? It will be closed.">
                                    <input type="hidden" name="report_id" value="<?= $rid ?>">
                                    <input type="hidden" name="action" value="dismiss">
                                    <?php csrf_field(); ?>
                                    <button type="submit">Dismiss</button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="expand-panel-row">
                    <td colspan="7" style="padding:0; border-bottom:none;">
                        <div class="expand-panel" id="detail-<?= $rid ?>">
                            <div class="expand-label">Reporter account</div>
                            <p class="mono" style="margin:0 0 10px;"><?= h(mask_national_id($r['citizen_id'])) ?></p>
                            <div class="expand-label">What was reported</div>
                            <p style="margin:0 0 4px;"><?= nl2br(h($r['description'])) ?></p>
                            <p class="meta-line">Channel: <?= h($r['channel']) ?> &middot; Reported loss: <?= h(fmt_kina($r['amount_lost'])) ?></p>
                            <form method="post" action="triage_action.php">
                                <input type="hidden" name="report_id" value="<?= $rid ?>">
                                <input type="hidden" name="action" value="note">
                                <?php csrf_field(); ?>
                                <div class="field">
                                    <label for="note-<?= $rid ?>">Add a note to the audit trail</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= (int)MAX_NOTE_LEN ?>" placeholder="Internal note&hellip;"></textarea>
                                </div>
                                <button type="submit" class="btn btn-default btn-sm">Save Note</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    <?php endif; ?>

<?php elseif ($active_tab === 'registry'): ?>

    <?php
    $q       = trim((string)($_GET['q'] ?? ''));
    $fstatus = $_GET['status'] ?? '';
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $per     = 15;

    $where = []; $params = [];
    if ($q !== '') { $where[] = 'target LIKE ?'; $params[] = '%' . normalize_target($q) . '%'; }
    if (in_array($fstatus, ['Submitted','Under Review','Escalated','Closed'], true)) {
        $where[] = 'status = ?'; $params[] = $fstatus;
    }
    $wsql  = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $total = (int)db_val("SELECT COUNT(*) FROM targets $wsql", $params);
    $pages = max(1, (int)ceil($total / $per));
    $page  = min($page, $pages);
    $targets = db_all("SELECT * FROM targets $wsql ORDER BY risk_score DESC, report_count DESC
                       LIMIT $per OFFSET " . (($page - 1) * $per), $params);
    $referred = db_all('SELECT DISTINCT target FROM referrals');
    $referred = array_column($referred, 'target');
    ?>
    <div class="page-head"><h2>Registry</h2>
        <p class="page-sub"><?= number_format($total) ?> tracked target<?= $total === 1 ? '' : 's' ?>.</p></div>

    <div class="panel filter-bar">
        <form method="get" action="index.php" class="inline-form" role="search">
            <input type="hidden" name="tab" value="registry">
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Filter by number or domain" aria-label="Filter registry" maxlength="120">
            <select name="status" aria-label="Filter by status">
                <option value="">Any status</option>
                <?php foreach (['Submitted','Under Review','Escalated','Closed'] as $s): ?>
                    <option <?= $fstatus === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-default btn-sm">Apply</button>
            <a class="btn btn-default btn-sm" href="export.php?what=registry">Export CSV</a>
        </form>
    </div>

    <?php if (!$targets): ?>
        <div class="panel"><div class="tab-empty">No targets match this filter.</div></div>
    <?php else: ?>
        <div class="panel">
        <div class="table-scroll">
        <table class="card-table">
            <thead><tr>
                <th scope="col">Target</th><th scope="col">Type</th><th scope="col">Reports</th>
                <th scope="col">Risk</th><th scope="col">Losses</th><th scope="col">Status</th><th scope="col">Last seen</th><th scope="col"><span class="sr-only">Actions</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($targets as $i => $t): $key = 'tg-' . $i; ?>
                <tr>
                    <td class="mono-cell card-title-cell"><?= h($t['target_display']) ?>
                        <?php if (in_array($t['target'], $referred, true)): ?><span class="badge badge-teal">Referred</span><?php endif; ?></td>
                    <td data-label="Type"><?= h($t['scam_type']) ?></td>
                    <td data-label="Reports"><?= (int)$t['report_count'] ?></td>
                    <td data-label="Risk"><span class="badge <?= risk_class((int)$t['risk_score']) ?>"><?= (int)$t['risk_score'] ?></span></td>
                    <td data-label="Losses"><?= h(fmt_kina($t['total_loss'])) ?></td>
                    <td data-label="Status"><span class="badge <?= badge_class($t['status']) ?>"><?= h($t['status']) ?></span></td>
                    <td data-label="Last seen"><?= h(fmt_date($t['last_seen'])) ?></td>
                    <td class="card-actions-cell">
                        <?php if (report_status_rank($t['status']) >= report_status_rank('Under Review') && $t['status'] !== 'Closed'): ?>
                            <button type="button" class="btn btn-default btn-sm" data-expand-toggle="<?= $key ?>">Escalate / Refer</button>
                        <?php else: ?>
                            <span class="muted-note">Needs review first</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr class="expand-panel-row"><td colspan="8" style="padding:0; border-bottom:none;">
                    <div class="expand-panel" id="<?= $key ?>">
                        <div class="split-forms">
                            <form method="post" action="escalate.php">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="target" value="<?= h($t['target']) ?>">
                                <div class="expand-label">Escalate to a containment partner</div>
                                <div class="field">
                                    <label for="p-<?= $key ?>">Partner organisation</label>
                                    <select id="p-<?= $key ?>" name="partner_org" required>
                                        <option value="">Select&hellip;</option>
                                        <?php foreach (partner_orgs() as $p): ?><option><?= h($p) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="r-<?= $key ?>">Reason</label>
                                    <textarea id="r-<?= $key ?>" name="reason" rows="3" maxlength="<?= (int)MAX_REASON_LEN ?>" required
                                        placeholder="Why this meets the threshold for containment&hellip;"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Send escalation</button>
                            </form>

                            <form method="post" action="referral.php">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="target" value="<?= h($t['target']) ?>">
                                <div class="expand-label">Refer to an agency</div>
                                <div class="field">
                                    <label for="a-<?= $key ?>">Agency</label>
                                    <select id="a-<?= $key ?>" name="agency" required>
                                        <?php foreach (referral_agencies() as $a): ?><option><?= h($a) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="n-<?= $key ?>">Reference note</label>
                                    <textarea id="n-<?= $key ?>" name="reference_note" rows="3" maxlength="<?= (int)MAX_NOTE_LEN ?>"
                                        placeholder="Case reference or context&hellip;"></textarea>
                                </div>
                                <button type="submit" class="btn btn-default btn-sm">Log referral</button>
                            </form>
                        </div>
                    </div>
                </td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>

        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Registry pages">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="<?= $p === $page ? 'current' : '' ?>"
                   href="index.php?tab=registry&amp;page=<?= $p ?>&amp;q=<?= urlencode($q) ?>&amp;status=<?= urlencode($fstatus) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>

<?php elseif ($active_tab === 'escalations'): ?>

    <div class="page-head"><h2>Escalations</h2>
        <p class="page-sub">Cases handed to containment partners, and what they did with them.</p></div>
    <?php
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per  = 20;
    $total_escs = (int)db_val('SELECT COUNT(*) FROM escalations');
    $pages = max(1, (int)ceil($total_escs / $per));
    $page  = min($page, $pages);
    $escs = db_all('SELECT * FROM escalations ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
    ?>
    <?php if (!$escs): ?>
        <div class="panel"><div class="tab-empty">Nothing has been escalated yet.</div></div>
    <?php else: ?>
        <div class="panel"><div class="table-scroll">
        <table class="card-table">
            <thead><tr><th scope="col">Ref</th><th scope="col">Target</th><th scope="col">Partner</th>
                <th scope="col">Raised</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($escs as $e): $eid = (int)$e['id']; ?>
                <tr class="expand-row" data-expand-toggle="esc-<?= $eid ?>">
                    <td class="mono-cell" data-label="Ref"><?= h($e['reference'] ?: escalation_reference($eid)) ?></td>
                    <td class="mono-cell card-title-cell"><?= h(display_target($e['target'])) ?></td>
                    <td data-label="Partner"><?= h($e['partner_org']) ?></td>
                    <td data-label="Raised"><?= h(fmt_date($e['created_at'])) ?></td>
                    <td data-label="Status"><span class="badge <?= badge_class($e['status']) ?>"><?= h($e['status']) ?></span></td>
                </tr>
                <tr class="expand-panel-row"><td colspan="5" style="padding:0;border-bottom:none;">
                    <div class="expand-panel" id="esc-<?= $eid ?>">
                        <div class="expand-label">Reason given</div>
                        <p style="margin:0 0 12px;"><?= nl2br(h($e['reason'])) ?></p>
                        <div class="expand-label">Audit trail</div>
                        <div class="timeline">
                        <?php foreach (db_all('SELECT * FROM escalation_audit WHERE escalation_id = ? ORDER BY created_at ASC, id ASC', [$eid]) as $a): ?>
                            <div class="timeline-item">
                                <div class="t-action"><?= h($a['action']) ?></div>
                                <div class="t-meta"><?= h(fmt_date($a['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <?php if ($e['status'] === 'Blocked/Suspended'): ?>
                        <div class="expand-label" style="margin-top:12px;">Reopen this case</div>
                        <form method="post" action="reopen_escalation.php">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="escalation_id" value="<?= $eid ?>">
                            <textarea name="reason" maxlength="<?= MAX_REASON_LEN ?>" rows="2" required
                                placeholder="Why is this block being reopened?"></textarea>
                            <button type="submit" class="btn btn-default btn-sm">Reopen</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div></div>
        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Escalation pages">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="<?= $p === $page ? 'current' : '' ?>"
                   href="index.php?tab=escalations&amp;page=<?= $p ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>

<?php elseif ($active_tab === 'referrals'): ?>

    <div class="page-head"><h2>Agency Referrals</h2>
        <p class="page-sub">Records of cases sent to RPNGC, PNGCERT or the NCSC. Containment and investigation run in parallel.</p></div>
    <?php
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per  = 20;
    $total_refs = (int)db_val('SELECT COUNT(*) FROM referrals');
    $pages = max(1, (int)ceil($total_refs / $per));
    $page  = min($page, $pages);
    $refs = db_all('SELECT * FROM referrals ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
    ?>
    <?php if (!$refs): ?>
        <div class="panel"><div class="tab-empty">No referrals logged yet.</div></div>
    <?php else: ?>
        <div class="panel"><div class="table-scroll">
        <table class="card-table">
            <thead><tr><th scope="col">Target</th><th scope="col">Agency</th><th scope="col">Referred by</th>
                <th scope="col">When</th><th scope="col">Note</th></tr></thead>
            <tbody>
            <?php foreach ($refs as $r): ?>
                <tr><td class="mono-cell card-title-cell"><?= h(display_target($r['target'])) ?></td>
                    <td data-label="Agency"><?= h($r['agency']) ?></td>
                    <td data-label="Referred by"><?= h($r['analyst_name']) ?></td>
                    <td data-label="When"><?= h(fmt_date($r['created_at'])) ?></td>
                    <td data-label="Note"><?= h($r['reference_note'] ?: '—') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div></div>
        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Referral pages">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="<?= $p === $page ? 'current' : '' ?>"
                   href="index.php?tab=referrals&amp;page=<?= $p ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>

<?php elseif ($active_tab === 'security'): ?>

    <div class="page-head"><h2>Security Log</h2>
        <p class="page-sub">Authentication, authorisation and abuse-control events. IP addresses are stored hashed, never in the clear.</p></div>
    <?php
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per  = 50;
    $total_events = (int)db_val('SELECT COUNT(*) FROM security_events');
    $pages = max(1, (int)ceil($total_events / $per));
    $page  = min($page, $pages);
    $events = db_all("SELECT * FROM security_events ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    ?>
    <?php if (!$events): ?>
        <div class="panel"><div class="tab-empty">No security events recorded yet.</div></div>
    <?php else: ?>
        <div class="panel"><div class="table-scroll">
        <table class="card-table">
            <thead><tr><th scope="col">When</th><th scope="col">Event</th><th scope="col">Severity</th>
                <th scope="col">Account</th><th scope="col">Detail</th></tr></thead>
            <tbody>
            <?php foreach ($events as $e): ?>
                <tr>
                    <td data-label="When"><?= h(fmt_date($e['created_at'])) ?></td>
                    <td class="mono-cell card-title-cell"><?= h($e['event']) ?></td>
                    <td data-label="Severity"><span class="badge <?= $e['severity'] === 'critical' ? 'badge-red' : ($e['severity'] === 'warning' ? 'badge-amber' : 'badge-grey') ?>"><?= h($e['severity']) ?></span></td>
                    <td class="mono-cell" data-label="Account"><?= h($e['actor'] ? mask_national_id($e['actor']) : '—') ?></td>
                    <td data-label="Detail"><?= h($e['detail'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div></div>
        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Security log pages">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="<?= $p === $page ? 'current' : '' ?>"
                   href="index.php?tab=security&amp;page=<?= $p ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>

<?php endif; ?>

<?php require APP_ROOT . '/app/views/footer.php'; ?>
