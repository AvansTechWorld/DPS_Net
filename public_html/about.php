<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>About DPS Net — Data Protection Service Network</title>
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
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/200/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<div class="login-screen">
  <div class="login-card" style="max-width:760px;text-align:left;">
    <a class="back-link" href="index.php">&larr; Back to DPS Net</a>
    <h1 style="font-size:21px;">About DPS Net</h1>
    <div class="prose">
      <h2>What it is</h2>
      <p>DPS Net (Data Protection Service Network) is Papua New Guinea's shared platform for
      reporting scams, verifying them, and acting on them. Citizens report a number, website or
      account that tried to scam them; Triage Officers verify the report and look for patterns
      across multiple reports; Containment Partners (telcos, banks, regulators) then act on the
      case &mdash; blocking a number, freezing an account, or delisting a scheme.</p>

      <h2>Why it exists</h2>
      <p>Scams in PNG are reported in fragments: a victim tells their bank, another tells their
      telco, a third posts on social media. Nobody sees the whole picture, so the same number
      keeps scamming people. DPS Net puts those fragments in one place so that one report becomes
      a pattern, and a pattern becomes action.</p>

      <h2>Who runs it</h2>
      <p>DPS Net is operated by the Digital Protection Service Network on behalf of the public.
      Triage is performed by authorised officers; containment is performed by the partner
      organisations that sign up to receive escalated cases. The platform does not make legal
      findings and does not determine guilt &mdash; it aggregates reports so that the people who
      can act have the evidence they need.</p>

      <h2>What it is not</h2>
      <p>DPS Net is not an emergency service. If money has just left your account, contact your
      bank or mobile money provider first, then RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>.
      It is also not a substitute for a police report &mdash; referrals to RPNGC, PNGCERT and the
      NCSC are tracked separately so that investigation runs in parallel with containment.</p>

      <h2>Open by design</h2>
      <p>Anyone can check a number, website or account on the public lookup before sending money.
      No sign-in is required to check; sign-in is only needed to submit a report or to work as
      staff. Reports are retained for <?= (int)RETENTION_MONTHS ?> months after a case is closed.</p>
    </div>
    <p style="margin-top:20px;"><a class="back-link" href="index.php">Back to DPS Net</a></p>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
PHP