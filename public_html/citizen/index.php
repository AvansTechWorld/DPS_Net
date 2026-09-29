<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('citizen');

$accent = 'public';
$role_label = 'Public User';
$active_tab = $_GET['tab'] ?? 'submit';
if (!in_array($active_tab, ['submit', 'my_reports', 'search'], true)) $active_tab = 'submit';

$nav_items = [
    ['key' => 'submit',     'label' => 'Submit Report',  'url' => 'index.php?tab=submit',     'icon' => 'submit'],
    ['key' => 'my_reports', 'label' => 'My Reports',     'url' => 'index.php?tab=my_reports', 'icon' => 'my_reports'],
    ['key' => 'search',     'label' => 'Search Registry','url' => 'index.php?tab=search',     'icon' => 'search'],
];
$page_title = 'DPS Net — Public Portal';
require APP_ROOT . '/app/views/header.php';
?>

<?php if ($active_tab === 'submit'): ?>

    <div class="page-head"><h2>Submit a Report</h2>
        <p class="page-sub">Report a number, website or account that tried to scam you. It takes about two minutes.</p>
    </div>

    <div class="draft-banner" id="draft-banner" style="display:none;">
        <span>A draft you started earlier has been restored below. It stays on this device until you submit it.</span>
        <a href="#" id="discard-draft">Discard</a>
    </div>

    <div class="panel" style="max-width:660px;">
        <form id="submit-report-form" method="post" action="submit_report.php">
            <?php csrf_field(); ?>
            <div class="field">
                <label for="f-target">What did they contact you from? <span class="req">*</span></label>
                <input type="text" id="f-target" name="target" placeholder="Phone number, website, or account handle"
                       autocomplete="off" maxlength="<?= (int)MAX_TARGET_LEN ?>" required>
                <div class="helper">A PNG number can be typed any way &mdash; 7123 4567, +675 7123 4567, or 675-7123-4567 all group together.</div>
            </div>
            <div class="field">
                <label for="f-type">What kind of scam was it? <span class="req">*</span></label>
                <select id="f-type" name="scam_type" required>
                    <option value="">Select a type&hellip;</option>
                    <?php foreach (scam_types() as $t): ?><option><?= h($t) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="f-channel">How did it reach you?</label>
                <select id="f-channel" name="channel">
                    <?php foreach (report_channels() as $c): ?><option><?= h($c) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="f-amount">Money lost, if any (Kina)</label>
                <input type="number" id="f-amount" name="amount_lost" min="0" step="0.01" value="0" inputmode="decimal">
                <div class="helper">Leave at 0 if you did not lose money. This helps rank which scams get stopped first.</div>
            </div>
            <div class="field">
                <label for="f-desc">What happened? <span class="req">*</span></label>
                <textarea id="f-desc" name="description" rows="5" maxlength="<?= (int)MAX_DESCRIPTION_LEN ?>"
                          placeholder="Include any messages, links, or requests for money. Do not include your PIN or password." required></textarea>
                <div class="helper"><span id="desc-count">0</span> / <?= (int)MAX_DESCRIPTION_LEN ?> characters</div>
            </div>
            <div class="field checkbox-field">
                <label><input type="checkbox" name="consent" value="1" required>
                    I confirm this report is truthful to the best of my knowledge, and I consent to it being
                    reviewed by authorised Triage Officers and, if escalated, shared with the relevant partner
                    organisation. <a href="../privacy.php" target="_blank" rel="noopener">How your data is handled</a></label>
            </div>
            <button type="submit" class="btn btn-primary" id="submit-report-btn" style="width:100%;">Submit Report</button>
        </form>
    </div>

    <div class="callout callout-warn" style="max-width:660px;">
        If money has just left your account, call your bank or mobile money provider first, then
        RPNGC on <?= h(RPNGC_EMERGENCY) ?>. This form is for the record, not for emergencies.
    </div>

<?php elseif ($active_tab === 'my_reports'): ?>

    <div class="page-head"><h2>My Reports</h2>
        <p class="page-sub">Everything you have reported, and exactly what has happened to it since.</p>
    </div>

    <?php $reports = db_all('SELECT * FROM reports WHERE citizen_id = ? ORDER BY created_at DESC', [$u['national_id']]); ?>

    <?php if (!$reports): ?>
        <div class="panel"><div class="tab-empty">You have not submitted any reports yet.
            <a href="index.php?tab=submit">Submit your first one</a>.</div></div>
    <?php else: ?>
        <div class="panel">
        <div class="table-scroll">
        <table class="card-table">
            <caption class="sr-only">Your submitted reports</caption>
            <thead><tr><th scope="col">Reference</th><th scope="col">Target</th><th scope="col">Type</th><th scope="col">Submitted</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
                <tr class="expand-row" data-expand-toggle="exp-<?= (int)$r['id'] ?>">
                    <td class="mono-cell card-title-cell"><?= h($r['reference'] ?: report_reference($r['id'])) ?></td>
                    <td class="mono-cell" data-label="Target"><?= h($r['target_display']) ?></td>
                    <td data-label="Type"><?= h($r['scam_type']) ?></td>
                    <td data-label="Submitted"><?= h(fmt_date($r['created_at'])) ?></td>
                    <td data-label="Status"><span class="badge <?= citizen_report_status($r)['class'] ?>"><?= h(citizen_report_status($r)['label']) ?></span></td>
                </tr>
                <tr class="expand-panel-row">
                    <td colspan="5" style="padding:0; border-bottom:none;">
                        <div class="expand-panel" id="exp-<?= (int)$r['id'] ?>">
                            <div class="expand-label">Status history</div>
                            <div class="timeline">
                                <?php // "Note added" entries are an analyst's internal working notes
                                      // (the triage form labels the field "Internal note..."); they were
                                      // never meant to be shown back to the citizen who filed the report. ?>
                                <?php foreach (db_all("SELECT * FROM report_audit WHERE report_id = ? AND action != 'Note added' ORDER BY created_at ASC, id ASC", [$r['id']]) as $a): ?>
                                    <div class="timeline-item">
                                        <div class="t-action"><?= h($a['action']) ?></div>
                                        <div class="t-meta"><?= h($a['actor']) ?> &middot; <?= h(fmt_date($a['created_at'])) ?></div>
                                        <?php if ($a['note']): ?><div class="t-note"><?= h($a['note']) ?></div><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    <?php endif; ?>

<?php elseif ($active_tab === 'search'): ?>

    <div class="page-head"><h2>Search Registry</h2>
        <p class="page-sub">Check whether a number, website or account has already been reported.</p>
    </div>
    <div class="panel" style="max-width:660px;">
        <form method="get" action="index.php" role="search">
            <input type="hidden" name="tab" value="search">
            <div class="field">
                <label for="q">Phone number, website or account</label>
                <input type="text" id="q" name="q" value="<?= h($_GET['q'] ?? '') ?>"
                       placeholder="e.g. +675 7123 4567 or quickcash-png.com" autocomplete="off" maxlength="<?= (int)MAX_TARGET_LEN ?>">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <?php if (!empty($_GET['q'])):
            $q = normalize_target(str_cut(trim($_GET['q']), MAX_TARGET_LEN));
            $t = db_one('SELECT * FROM targets WHERE target = ?', [$q]);
        ?>
            <div class="search-result">
                <?php if ($t): ?>
                    <div class="target mono"><?= h($t['target_display']) ?></div>
                    <p style="margin:0 0 10px;">
                        <strong><?= (int)$t['report_count'] ?></strong> report<?= (int)$t['report_count'] === 1 ? '' : 's' ?> on file
                        &middot; currently <span class="badge <?= badge_class($t['status']) ?>"><?= h($t['status']) ?></span>
                        &middot; <span class="badge <?= risk_class((int)$t['risk_score']) ?>"><?= h(risk_band((int)$t['risk_score'])) ?> risk</span>
                    </p>
                    <div style="font-size:12.5px; color:var(--text-muted);">
                        Most reported as <?= h($t['scam_type']) ?> &middot; last reported <?= h(fmt_date($t['last_seen'])) ?>
                    </div>
                <?php else: ?>
                    <div>No reports found for <span class="mono"><?= h($q) ?></span>. If you believe this is a scam,
                    <a href="index.php?tab=submit">submit a report</a> so others can be warned.</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

<?php endif; ?>

<?php require APP_ROOT . '/app/views/footer.php'; ?>
