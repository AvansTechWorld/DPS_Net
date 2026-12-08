<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$page_title = 'How your data is handled — DPS Net';
$active_page = 'contact';
require APP_ROOT . '/app/views/public_header.php';
?>
<article class="site-content">
  <h1 class="site-page-title">How your data is handled</h1>

  <h2>What is collected</h2>
  <p>When you submit a report, DPS Net stores the target you reported, the scam category, the channel it reached you through, your description, any amount lost, and the SevisPass identity you verified with. Nothing else is collected. There is no tracking and no advertising.</p>

  <h2>Who can see it</h2>
  <p>Your full report is visible to authorised Triage Officers. A Containment Partner (a telco, bank or regulator) sees only the target and the reason for escalation for cases escalated to their own organisation — never your name, your National ID, or your description. Public lookups show aggregate counts and status only.</p>

  <h2>Identity minimisation</h2>
  <p>National ID numbers are masked everywhere except on your own account panel. Staff see a masked identifier in case listings.</p>

  <h2>How long it is kept</h2>
  <p>Reports and audit records are retained for <?= (int)RETENTION_MONTHS ?> months from the date a case is closed, then reviewed for deletion. Audit trails are append-only: an entry is never edited or removed, because the integrity of the record is what makes escalation defensible.</p>

  <h2>Security</h2>
  <p>All state-changing actions require a one-time token. Access is enforced by role on the server, not hidden in the interface. Authentication events, authorisation failures and rate limiting are logged. The database and configuration live outside the web-served directory and cannot be requested by URL.</p>

  <h2>Reporting a vulnerability</h2>
  <p>Security researchers are welcome. See <a href="/.well-known/security.txt">security.txt</a>.</p>

  <h2>Limits of this system</h2>
  <p>DPS Net aggregates reports for review. It does not make legal findings or determinations of guilt, and being listed here is not a criminal finding. For emergencies, contact RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>.</p>
</article>
<?php require APP_ROOT . '/app/views/public_footer.php'; ?>