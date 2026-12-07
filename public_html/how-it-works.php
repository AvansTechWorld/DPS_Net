<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>How it works — DPS Net</title>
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
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/200/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<div class="login-screen">
  <div class="login-card" style="max-width:760px;text-align:left;">
    <a class="back-link" href="index.php">&larr; Back to DPS Net</a>
    <h1 style="font-size:21px;">How DPS Net works</h1>
    <div class="prose">
      <h2>The three steps</h2>
      <ol>
        <li><strong>A citizen reports.</strong> A number, website, or account that tried to scam them.
        The report includes what happened, how they were contacted, and any money lost. The target
        is normalised automatically, so "7123 4567", "+675 7123 4567" and "675-7123-4567" all
        group onto one registry entry.</li>
        <li><strong>A Triage Officer verifies it.</strong> They confirm the report is genuine,
        check whether other people reported the same target, and assign a risk score from
        corroboration, scam category, reported loss and age. Targets are worked in risk order, not
        first-in-first-out.</li>
        <li><strong>A Containment Partner acts.</strong> A telco, bank or regulator that the case
        was escalated to blocks the number, freezes the account, or delists the scheme, and records
        the outcome. The citizen who reported it is told what happened.</li>
      </ol>

      <h2>What each portal does</h2>
      <ul>
        <li><strong>Public portal</strong> &mdash; submit a report, view your own reports and their
        status history, and search the registry to see whether a number or site was already reported.</li>
        <li><strong>Triage (analyst) portal</strong> &mdash; a risk-ranked triage queue, the registry
        with filters and pagination, CSV evidence export (logged as a privileged action), an
        analyst overview with 30-day loss totals, and referrals to RPNGC, PNGCERT and the NCSC.</li>
        <li><strong>Partner portal</strong> &mdash; a case queue scoped to your organisation only, with
        status updates and a full audit trail. Partners never see the reporter's identity or report text.</li>
      </ul>

      <h2>Privacy by construction</h2>
      <p>National IDs are masked everywhere except on the owner's own panel. Partners see only the
      target and the reason for escalation. The database and configuration live outside the
      web-served directory. Every state change requires a one-time token, and access is enforced
      by role on the server.</p>

      <h2>Investigation and containment run in parallel</h2>
      <p>Referrals to law-enforcement and national response agencies are tracked on a separate
      track from containment, because investigation and containment are different jobs that happen
      at the same time. A case can be escalated to a partner and referred to RPNGC in the same step.</p>
    </div>
    <p style="margin-top:20px;"><a class="back-link" href="index.php">Back to DPS Net</a></p>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
PHP