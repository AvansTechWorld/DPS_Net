<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$page_title = 'Contact — DPS Net';
$active_page = 'contact';
require APP_ROOT . '/app/views/public_header.php';
?>
<article class="site-content">
  <h1 class="site-page-title">Contact</h1>

  <h2>Emergencies</h2>
  <p>If money has just left your account, contact your bank or mobile money provider first, then RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>. DPS Net is not an emergency service and cannot recover funds.</p>

  <h2>Reporting a scam</h2>
  <p>Use the <a href="verify.php?role=citizen">public portal</a> to submit a report, or the <a href="lookup.php">public lookup</a> to check a number before you trust it.</p>

  <h2>Staff and partner enquiries</h2>
  <p>Triage Officer and Containment Partner accounts are provisioned by the operations team. Email the platform administrator for access requests. See the user management documentation in the repository for how accounts are added.</p>

  <h2>Security reports</h2>
  <p>Security researchers are welcome. See <a href="/.well-known/security.txt">security.txt</a>.</p>

  <h2>Feedback</h2>
  <p>Feedback on the platform, the scam categories, or the verification process is welcome via the same administrator contact. Please do not include personal identifiers or report details in general feedback.</p>
</article>
<?php require APP_ROOT . '/app/views/public_footer.php'; ?>