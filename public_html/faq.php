<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$page_title = 'Frequently asked questions — DPS Net';
$active_page = 'faq';
require APP_ROOT . '/app/views/public_header.php';
?>
<article class="site-content">
  <h1 class="site-page-title">Frequently asked questions</h1>

  <h2>Do I need an account to check a number?</h2>
  <p>No. The public lookup works without signing in. You only need a SevisPass identity to submit a report, so that reports can be followed up and the system can see whether the same person reported the same thing twice.</p>

  <h2>What happens after I submit a report?</h2>
  <p>A Triage Officer reviews it, checks it against other reports, and either marks it Under Review, escalates it to a partner, refers it to a law-enforcement or national response agency, or closes it. You can follow the status on "My Reports", which shows the full history of what happened.</p>

  <h2>Will the scammer know I reported them?</h2>
  <p>No. Your name and National ID are never shown to the partner who receives the case, and they are masked everywhere except on your own account panel. Partners see only the target and the reason for escalation.</p>

  <h2>What if I lost money?</h2>
  <p>Report it here for the record, but call your bank or mobile money provider first, then RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>. DPS Net is not an emergency service and cannot recover funds.</p>

  <h2>How long are reports kept?</h2>
  <p>Reports and audit records are retained for <?= (int)RETENTION_MONTHS ?> months after a case is closed, then reviewed for deletion. Audit trails are append-only.</p>

  <h2>Is DPS Net a court or a regulator?</h2>
  <p>No. It aggregates citizen reports for review. It does not make legal findings or determine guilt, and appearing in the registry is not a criminal finding.</p>

  <h2>Who can use the staff portals?</h2>
  <p>Authorised Triage Officers and Containment Partners. Accounts are provisioned by the operations team; see the user management documentation in the repository for how new accounts are added.</p>
</article>
<?php require APP_ROOT . '/app/views/public_footer.php'; ?>