<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$raw = trim((string)($_GET['q'] ?? ''));
$result = null;
$canonical = '';

if ($raw !== '') {
    if (str_len($raw) > MAX_TARGET_LEN) $raw = str_cut($raw, MAX_TARGET_LEN);
    $canonical = normalize_target($raw);
    // Public view is deliberately aggregate-only: counts and status,
    // never the reporters or the report text.
    $result = db_one('SELECT target, target_display, target_type, scam_type, status,
                             report_count, risk_score, first_seen, last_seen
                      FROM targets WHERE target = ?', [$canonical]);
    if ($result && $result['status'] === 'Closed') {
        // targets has no outcome column of its own -- borrow the most
        // recently closed report against the same target so a public
        // lookup gives the same honest answer as the citizen's own
        // "My Reports" view, not a bare "Closed".
        $latest = db_one("SELECT outcome FROM reports WHERE target = ? AND status = 'Closed'
                           ORDER BY closed_at DESC, updated_at DESC LIMIT 1", [$canonical]);
        $result['outcome'] = $latest['outcome'] ?? null;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Check a number or website — DPS Net</title>
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/tokens.css?v=11">
<link rel="stylesheet" href="assets/theme-light.css?v=11">
<link rel="stylesheet" href="assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="assets/style.css?v=11">
<script src="assets/theme-init.js"></script>
</head>
<body>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<div class="login-screen">
  <div class="login-card login-card--wide">
    <a class="back-link" href="index.php">&larr; Back to DPS Net</a>
    <h1 class="lookup-title">Check before you trust</h1>
    <div class="tagline">Look up a phone number, website or account against the national scam register.</div>

    <form method="get" action="lookup.php" role="search">
        <div class="field">
            <label for="q">Phone number, website or account</label>
            <input type="text" id="q" name="q" class="mono" value="<?= h($raw) ?>" placeholder="e.g. 7123 4567" autocomplete="off" maxlength="120" required>
        </div>
        <div class="verify-actions">
            <button type="submit" class="btn btn-primary btn-lg btn-block">Check it</button>
        </div>
    </form>

    <?php if ($raw !== ''): ?>
      <div class="search-result">
        <?php if ($result): ?>
            <div class="target mono"><?= h($result['target_display']) ?></div>
            <p class="lookup-p">
                This <?= h($result['target_type'] === 'phone' ? 'number' : ($result['target_type'] === 'domain' ? 'website' : 'account')) ?>
                has <strong><?= (int)$result['report_count'] ?></strong>
                report<?= (int)$result['report_count'] === 1 ? '' : 's' ?> on file and is currently
                <?php $disp = citizen_status_display($result['status'], $result['outcome'] ?? null); ?>
                <span class="badge <?= $disp['class'] ?>"><?= h($disp['label']) ?></span>.
            </p>
            <p class="lookup-p">
                Risk assessment:
                <span class="badge <?= risk_class((int)$result['risk_score']) ?>"><?= h(risk_band((int)$result['risk_score'])) ?></span>
                &middot; most reported as <strong><?= h($result['scam_type']) ?></strong>
            </p>
            <div class="lookup-meta">
                First reported <?= h(fmt_date($result['first_seen'])) ?> &middot; last reported <?= h(fmt_date($result['last_seen'])) ?>
            </div>
            <div class="callout callout-warn lookup-callout">
                Do not send money or share codes with this contact. If you have already paid,
                contact your bank or mobile money provider immediately, and RPNGC on <?= h(RPNGC_EMERGENCY) ?>.
            </div>
        <?php else: ?>
            <div>No reports found for <span class="mono"><?= h($canonical) ?></span>.</div>
            <div class="callout lookup-callout">
                No record is not the same as safe &mdash; it may simply be new. If something feels wrong,
                <a href="verify.php?role=citizen">submit a report</a> so others can be warned.
            </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="login-footer">
    <strong>DPS Net</strong> shows aggregate report counts only. Reporter identities are never published.
    <a href="trends.php">See current scam trends</a>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
