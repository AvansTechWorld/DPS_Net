<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>How your data is handled — DPS Net</title>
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
  <div class="login-card" style="max-width:720px;text-align:left;">
    <a class="back-link" href="index.php">&larr; Back to DPS Net</a>
    <h1 style="font-size:21px;">How your data is handled</h1>
    <div class="prose">
      <h2>What is collected</h2>
      <p>When you submit a report, DPS Net stores the target you reported, the scam category,
      the channel it reached you through, your description, any amount lost, and the SevisPass
      identity you verified with. Nothing else is collected. There is no tracking and no advertising.</p>

      <h2>Who can see it</h2>
      <p>Your full report is visible to authorised Triage Officers. A Containment Partner
      (a telco, bank or regulator) sees only the target and the reason for escalation for cases
      escalated to their own organisation &mdash; never your name, your National ID, or your
      description. Public lookups show aggregate counts and status only.</p>

      <h2>Identity minimisation</h2>
      <p>National ID numbers are masked everywhere except on your own account panel. Staff see a
      masked identifier in case listings.</p>

      <h2>How long it is kept</h2>
      <p>Reports and audit records are retained for <?= (int)RETENTION_MONTHS ?> months from the
      date a case is closed, then reviewed for deletion. Audit trails are append-only: an entry is
      never edited or removed, because the integrity of the record is what makes escalation
      defensible.</p>

      <h2>Security</h2>
      <p>All state-changing actions require a one-time token. Access is enforced by role on the
      server, not hidden in the interface. Authentication events, authorisation failures and rate
      limiting are logged. The database and configuration live outside the web-served directory
      and cannot be requested by URL.</p>

      <h2>Reporting a vulnerability</h2>
      <p>Security researchers are welcome. See <a href="/.well-known/security.txt">security.txt</a>.</p>

      <h2>Limits of this system</h2>
      <p>DPS Net aggregates reports for review. It does not make legal findings or determinations of
      guilt, and being listed here is not a criminal finding. For emergencies, contact RPNGC on
      <strong><?= h(RPNGC_EMERGENCY) ?></strong>.</p>
    </div>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
