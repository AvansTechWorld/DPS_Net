<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$page_title = 'About DPS Net — Data Protection Service Network';
$active_page = 'about';
require APP_ROOT . '/app/views/public_header.php';
?>
<article class="site-content">
  <h1 class="site-page-title">About DPS Net</h1>
  <p class="site-lede">Papua New Guinea's shared platform for reporting scams, verifying them, and acting on them.</p>

  <h2>What it is</h2>
  <p>DPS Net (Data Protection Service Network) brings together citizens, Triage Officers and Containment Partners. Citizens report a number, website or account that tried to scam them; Triage Officers verify the report and look for patterns across multiple reports; Containment Partners (telcos, banks, regulators) then act on the case — blocking a number, freezing an account, or delisting a scheme.</p>

  <h2>Why it exists</h2>
  <p>Scams in PNG are reported in fragments: a victim tells their bank, another tells their telco, a third posts on social media. Nobody sees the whole picture, so the same number keeps scamming people. DPS Net puts those fragments in one place so that one report becomes a pattern, and a pattern becomes action.</p>

  <h2>Who runs it</h2>
  <p>DPS Net is operated by the Digital Protection Service Network on behalf of the public. Triage is performed by authorised officers; containment is performed by the partner organisations that sign up to receive escalated cases. The platform does not make legal findings and does not determine guilt — it aggregates reports so that the people who can act have the evidence they need.</p>

  <h2>What it is not</h2>
  <p>DPS Net is not an emergency service. If money has just left your account, contact your bank or mobile money provider first, then RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>. It is also not a substitute for a police report — referrals to RPNGC, PNGCERT and the NCSC are tracked separately so that investigation runs in parallel with containment.</p>

  <h2>Open by design</h2>
  <p>Anyone can check a number, website or account on the public lookup before sending money. No sign-in is required to check; sign-in is only needed to submit a report or to work as staff. Reports are retained for <?= (int)RETENTION_MONTHS ?> months after a case is closed.</p>
</article>
<?php require APP_ROOT . '/app/views/public_footer.php'; ?>