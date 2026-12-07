<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Contact — DPS Net</title>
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
    <h1 style="font-size:21px;">Contact</h1>
    <div class="prose">
      <h2>Emergencies</h2>
      <p>If money has just left your account, contact your bank or mobile money provider first, then
      RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>. DPS Net is not an emergency service and
      cannot recover funds.</p>

      <h2>Reporting a scam</h2>
      <p>Use the <a href="verify.php?role=citizen">public portal</a> to submit a report, or the
      <a href="lookup.php">public lookup</a> to check a number before you trust it.</p>

      <h2>Staff and partner enquiries</h2>
      <p>Triage Officer and Containment Partner accounts are provisioned by the operations team.
      Email the platform administrator for access requests. See the user management documentation in
      the repository for how accounts are added.</p>

      <h2>Security reports</h2>
      <p>Security researchers are welcome. See <a href="/.well-known/security.txt">security.txt</a>.</p>

      <h2>Feedback</h2>
      <p>Feedback on the platform, the scam categories, or the verification process is welcome via
      the same administrator contact. Please do not include personal identifiers or report details
      in general feedback.</p>
    </div>
    <p style="margin-top:20px;"><a class="back-link" href="index.php">Back to DPS Net</a></p>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
PHP