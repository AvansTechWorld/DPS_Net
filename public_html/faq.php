<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Frequently asked questions — DPS Net</title>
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
  <div class="login-card" style="max-width:760px;text-align:left;">
    <a class="back-link" href="index.php">&larr; Back to DPS Net</a>
    <h1 style="font-size:21px;">Frequently asked questions</h1>
    <div class="prose">
      <h2>Do I need an account to check a number?</h2>
      <p>No. The public lookup works without signing in. You only need a SevisPass identity to submit
      a report, so that reports can be followed up and the system can see whether the same person
      reported the same thing twice.</p>

      <h2>What happens after I submit a report?</h2>
      <p>A Triage Officer reviews it, checks it against other reports, and either marks it Under Review,
      escalates it to a partner, refers it to a law-enforcement or national response agency, or closes
      it. You can follow the status on "My Reports", which shows the full history of what happened.</p>

      <h2>Will the scammer know I reported them?</h2>
      <p>No. Your name and National ID are never shown to the partner who receives the case, and they
      are masked everywhere except on your own account panel. Partners see only the target and the
      reason for escalation.</p>

      <h2>What if I lost money?</h2>
      <p>Report it here for the record, but call your bank or mobile money provider first, then RPNGC
      on <strong><?= h(RPNGC_EMERGENCY) ?></strong>. DPS Net is not an emergency service and cannot
      recover funds.</p>

      <h2>How long are reports kept?</h2>
      <p>Reports and audit records are retained for <?= (int)RETENTION_MONTHS ?> months after a case is
      closed, then reviewed for deletion. Audit trails are append-only.</p>

      <h2>Is DPS Net a court or a regulator?</h2>
      <p>No. It aggregates citizen reports for review. It does not make legal findings or determine
      guilt, and appearing in the registry is not a criminal finding.</p>

      <h2>Who can use the staff portals?</h2>
      <p>Authorised Triage Officers and Containment Partners. Accounts are provisioned by the
      operations team; see the user management documentation in the repository for how new accounts
      are added.</p>
    </div>
    <p style="margin-top:20px;"><a class="back-link" href="index.php">Back to DPS Net</a></p>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
PHP