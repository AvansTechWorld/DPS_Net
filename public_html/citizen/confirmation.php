<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('citizen');

$ref = trim((string)($_GET['ref'] ?? ''));

// Scoped to the signed-in citizen -- a reference number is guessable
// enough (sequential-looking) that this must not be a plain lookup by
// reference alone, or one citizen could read another's confirmation
// (and, by extension, their target/scam-type/status) just by editing
// the URL. Same IDOR defence used throughout the rest of the app.
$report = $ref !== ''
    ? db_one('SELECT * FROM reports WHERE reference = ? AND citizen_id = ?', [$ref, $u['national_id']])
    : null;

if (!$report) {
    // Either a bad/foreign reference, or someone landed here directly.
    // Send them somewhere useful rather than showing an empty page.
    redirect('index.php?tab=my_reports');
}

$target_row = db_one('SELECT report_count FROM targets WHERE target = ?', [$report['target']]);
$sibling_count = (int)($target_row['report_count'] ?? 1);

$page_title = 'Report submitted — DPS Net';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($page_title) ?></title>
<link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
<link rel="stylesheet" href="../assets/tokens.css?v=11">
<link rel="stylesheet" href="../assets/theme-light.css?v=11">
<link rel="stylesheet" href="../assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="../assets/style.css?v=11">
<script src="../assets/theme-init.js"></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>

<div class="login-screen">
  <div class="login-card" style="max-width:520px;" id="main-content">
      <div class="verify-state verify-success" style="padding-top:6px;">
          <div class="check">&#10003;</div>
          <h1 style="font-size:20px; margin:0 0 2px;">Report submitted</h1>
          <p class="text-muted-sm" style="margin:0 0 16px;">A Triage Officer will review it — here's what to expect.</p>

          <div class="verify-detail" style="text-align:left;">
              <div class="row">
                  <span>Reference number</span>
                  <span class="mono" id="ref-value"><?= h($report['reference']) ?></span>
              </div>
              <div class="row"><span>Status</span><span><?php $d = citizen_status_display($report['status'], $report['outcome'] ?? null); ?><span class="badge <?= $d['class'] ?>"><?= h($d['label']) ?></span></span></div>
              <div class="row"><span>Target reported</span><span class="mono"><?= h($report['target_display']) ?></span></div>
          </div>

          <button type="button" class="btn" id="copy-ref-btn" style="width:100%; margin-bottom:16px;">Copy reference number</button>

          <div style="text-align:left; font-size:var(--text-dense); color:var(--text-muted); line-height:1.5;">
              <p style="margin:0 0 8px;"><strong style="color:var(--text);">What happens next:</strong>
                  A Triage Officer reviews new reports in priority order. You'll see status updates here
                  any time you sign back in — check <a href="index.php?tab=my_reports">My Reports</a> whenever you want.</p>
              <?php if ($sibling_count > 1): ?>
              <p style="margin:0 0 8px;">This target already has <strong><?= $sibling_count ?></strong> reports on file,
                  including yours — multiple reports raise its triage priority.</p>
              <?php endif; ?>
              <p style="margin:0;">You don't need to do anything else right now. If you're in immediate danger or
                  losing money as this is happening, contact RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong> —
                  this form is for the record, not for emergencies.</p>
          </div>
      </div>

      <div class="login-footer">
          <a href="index.php?tab=my_reports">View all my reports</a> &middot; <a href="index.php?tab=submit">Submit another report</a>
      </div>
  </div>
</div>
<script>
(function () {
    var btn = document.getElementById('copy-ref-btn');
    var val = document.getElementById('ref-value');
    if (!btn || !val) return;
    btn.addEventListener('click', function () {
        var text = val.textContent.trim();
        function done(ok) {
            btn.textContent = ok ? 'Copied' : 'Could not copy — select it manually';
            setTimeout(function () { btn.textContent = 'Copy reference number'; }, 2000);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
        } else {
            done(false);
        }
    });
})();
</script>
<script src="../assets/theme-toggle.js"></script>
</body>
</html>
