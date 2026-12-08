<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = current_user();
if ($u) redirect(portal_home($u['role']));

// Live figures so the landing page reflects the real register.
$stat_reports = (int)db_val("SELECT COUNT(*) FROM reports");
$stat_targets = (int)db_val("SELECT COUNT(*) FROM targets");
$stat_actioned = (int)db_val("SELECT COUNT(*) FROM escalations WHERE status IN ('Blocked/Suspended','Resolved')");

$page_title = APP_NAME . ' — Report a scam in Papua New Guinea';
$active_page = 'home';
require APP_ROOT . '/app/views/public_header.php';
?>

<section class="hero">
  <div class="hero-inner">
    <span class="hero-eyebrow">Government of Papua New Guinea · Digital Protection Service Network</span>
    <h1>Report a scam. Get it verified. Get it stopped.</h1>
    <p class="hero-lede">DPS Net is the shared platform where citizens, Triage Officers and Containment Partners (telcos, banks, regulators) work the same case — so one report becomes a pattern, and a pattern becomes action.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="verify.php?role=citizen">Report a scam</a>
      <a class="btn btn-default" href="lookup.php">Check a number first</a>
    </div>
    <div class="hero-stats">
      <div class="hero-stat"><div class="num"><?= number_format($stat_reports) ?></div><div class="label">reports on file</div></div>
      <div class="hero-stat"><div class="num"><?= number_format($stat_targets) ?></div><div class="label">numbers &amp; sites tracked</div></div>
      <div class="hero-stat"><div class="num"><?= number_format($stat_actioned) ?></div><div class="label">cases actioned by partners</div></div>
    </div>

    <form class="quick-lookup" method="get" action="lookup.php" role="search">
      <label for="quick-q">Check a number, website or account before you trust it</label>
      <div class="quick-lookup-row">
        <input type="text" id="quick-q" name="q" placeholder="e.g. 7123 4567 or quickcash-png.com" autocomplete="off" required>
        <button type="submit" class="btn btn-primary">Check it</button>
      </div>
    </form>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="section-head">
      <div class="section-eyebrow">How it works</div>
      <h2 class="section-title">Three steps from report to action</h2>
      <p class="section-lede">Every report moves through the same path, so nothing is lost between the person who saw the scam and the organisation that can stop it.</p>
    </div>
    <div class="steps">
      <div class="step">
        <div class="step-num step-num--1">1</div>
        <h3 class="step-title">A citizen reports</h3>
        <p class="step-body">A scam number, website, or account they encountered — in a few minutes, no technical knowledge needed.</p>
      </div>
      <div class="step">
        <div class="step-num step-num--2">2</div>
        <h3 class="step-title">A Triage Officer verifies it</h3>
        <p class="step-body">Confirms the report is real and checks whether others reported the same thing, turning one report into a pattern.</p>
      </div>
      <div class="step">
        <div class="step-num step-num--3">3</div>
        <h3 class="step-title">A Containment Partner acts</h3>
        <p class="step-body">Blocks a number, freezes an account, or delists a scheme — and records the outcome for the audit trail.</p>
      </div>
    </div>
  </div>
</section>

<section class="section section--alt">
  <div class="section-inner">
    <div class="section-head">
      <div class="section-eyebrow">Portals</div>
      <h2 class="section-title">Choose the portal that matches who you are</h2>
      <p class="section-lede">One platform, three roles. Pick the one that fits.</p>
    </div>
    <div class="portals">
      <a class="portal-card" href="verify.php?role=citizen">
        <div class="portal-icon portal-icon--public"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 21c-4-3.2-7-6.8-7-11a7 7 0 0 1 14 0c0 4.2-3 7.8-7 11Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.4" stroke="currentColor" stroke-width="1.7"/></svg></div>
        <h3 class="portal-title">Report a Scam</h3>
        <div class="portal-who">For any citizen who encountered a scam</div>
        <ul class="portal-bullets">
          <li>Submit a report in a few minutes</li>
          <li>Track what happens to your report</li>
          <li>See if a number or site was already reported</li>
        </ul>
        <span class="portal-cta">Start a report &rarr;</span>
      </a>

      <a class="portal-card" href="verify.php?role=analyst">
        <div class="portal-icon portal-icon--analyst"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M9 11l2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg></div>
        <h3 class="portal-title">Verify &amp; Triage Reports</h3>
        <div class="portal-who">For staff who confirm reports are real</div>
        <ul class="portal-bullets">
          <li>Work a risk-ranked triage queue</li>
          <li>Confirm patterns across multiple reports</li>
          <li>Escalate, refer to RPNGC, and export evidence</li>
        </ul>
        <span class="portal-cta">Sign in to triage &rarr;</span>
      </a>

      <a class="portal-card" href="verify.php?role=partner">
        <div class="portal-icon portal-icon--partner"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3l7 3v6c0 4.6-3 8.4-7 9.5C8 20.4 5 16.6 5 12V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></div>
        <h3 class="portal-title">Take Action on Cases</h3>
        <div class="portal-who">For telcos, banks, or regulator staff</div>
        <ul class="portal-bullets">
          <li>See only cases escalated to your organisation</li>
          <li>Block, freeze, or delist as appropriate</li>
          <li>Record the outcome for the audit trail</li>
        </ul>
        <span class="portal-cta">Sign in to act &rarr;</span>
      </a>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="cta-band">
      <div>
        <h3>Not sure if a message is a scam?</h3>
        <p>Check the number, website or account on the public lookup — no sign-in required.</p>
      </div>
      <a class="btn btn-primary" href="lookup.php">Check a number</a>
    </div>
    <div style="text-align:center; color: var(--text-muted); font-size: var(--text-dense);">
      <a href="scams.php">Browse the scam register</a> &middot; <a href="trends.php">See current scam trends</a> &middot; <a href="about.php">About DPS Net</a> &middot; <a href="faq.php">FAQ</a>
    </div>
  </div>
</section>

<?php require APP_ROOT . '/app/views/public_footer.php'; ?>