<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$page_title = 'How DPS Net works';
$active_page = 'how';
require APP_ROOT . '/app/views/public_header.php';
?>
<article class="site-content">
  <h1 class="site-page-title">How DPS Net works</h1>
  <p class="site-lede">Three steps from a scam report to containment.</p>

  <div class="site-steps">
    <div class="site-step">
      <div class="site-step-num site-step-num--public">1</div>
      <div class="site-step-body"><strong>A citizen reports.</strong> A number, website, or account that tried to scam them. The report includes what happened, how they were contacted, and any money lost. The target is normalised automatically, so "7123 4567", "+675 7123 4567" and "675-7123-4567" all group onto one registry entry.</div>
    </div>
    <div class="site-step">
      <div class="site-step-num site-step-num--analyst">2</div>
      <div class="site-step-body"><strong>A Triage Officer verifies it.</strong> They confirm the report is genuine, check whether other people reported the same target, and assign a risk score from corroboration, scam category, reported loss and age. Targets are worked in risk order, not first-in-first-out.</div>
    </div>
    <div class="site-step">
      <div class="site-step-num site-step-num--partner">3</div>
      <div class="site-step-body"><strong>A Containment Partner acts.</strong> A telco, bank or regulator that the case was escalated to blocks the number, freezes the account, or delists the scheme, and records the outcome. The citizen who reported it is told what happened.</div>
    </div>
  </div>

  <h2>What each portal does</h2>
  <ul>
    <li><strong>Public portal</strong> — submit a report, view your own reports and their status history, and search the registry to see whether a number or site was already reported.</li>
    <li><strong>Triage (analyst) portal</strong> — a risk-ranked triage queue, the registry with filters and pagination, CSV evidence export (logged as a privileged action), an analyst overview with 30-day loss totals, and referrals to RPNGC, PNGCERT and the NCSC.</li>
    <li><strong>Partner portal</strong> — a case queue scoped to your organisation only, with status updates and a full audit trail. Partners never see the reporter's identity or report text.</li>
  </ul>

  <h2>Privacy by construction</h2>
  <p>National IDs are masked everywhere except on the owner's own panel. Partners see only the target and the reason for escalation. The database and configuration live outside the web-served directory. Every state change requires a one-time token, and access is enforced by role on the server.</p>

  <h2>Investigation and containment run in parallel</h2>
  <p>Referrals to law-enforcement and national response agencies are tracked on a separate track from containment, because investigation and containment are different jobs that happen at the same time. A case can be escalated to a partner and referred to RPNGC in the same step.</p>
</article>
<?php require APP_ROOT . '/app/views/public_footer.php'; ?>