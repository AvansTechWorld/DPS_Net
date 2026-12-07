<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = current_user();
if ($u) redirect(portal_home($u['role']));

// Live figures so the landing page reflects the real register.
$stat_reports = (int)db_val("SELECT COUNT(*) FROM reports");
$stat_targets = (int)db_val("SELECT COUNT(*) FROM targets");
$stat_actioned = (int)db_val("SELECT COUNT(*) FROM escalations WHERE status IN ('Blocked/Suspended','Resolved')");
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>DPS Net — Report a scam in Papua New Guinea</title>
<meta name="description" content="DPS Net is Papua New Guinea's shared platform for reporting scams, verifying them, and acting on them.">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/tokens.css?v=11">
<link rel="stylesheet" href="assets/theme-light.css?v=11">
<link rel="stylesheet" href="assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="assets/style.css?v=11">
<script src="assets/theme-init.js"></script>
</head>
<body>
<a class="skip-link" href="#portals">Skip to portal selection</a>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>
<header class="site-nav">
  <div class="site-nav-inner">
    <a class="site-wordmark" href="index.php">
      <span class="brand-mark"><img src="assets/logo.svg" width="24" height="24" alt="" aria-hidden="true"></span>
      <span class="site-wordmark-text">DPS Net</span>
    </a>
    <nav class="site-nav-links" aria-label="Site">
      <a href="about.php">About</a>
      <a href="how-it-works.php">How it works</a>
      <a href="faq.php">FAQ</a>
      <a href="contact.php">Contact</a>
    </nav>
    <div class="site-nav-cta">
      <a class="btn btn-default btn-sm" href="lookup.php">Check a number</a>
      <a class="btn btn-primary btn-sm" href="verify.php?role=citizen">Report a scam</a>
    </div>
  </div>
</header>
<div class="landing">
    <div class="landing-inner">

        <div class="wordmark landing-wordmark">
            <span class="brand-mark">
                <img src="assets/logo.svg" width="28" height="28" alt="" aria-hidden="true">
            </span>
            <h1>DPS Net</h1>
        </div>
        <div class="landing-tagline">Data Protection Service Network &mdash; report a scam, get it verified, get it stopped</div>

        <div class="landing-stats">
            <div><strong><?= number_format($stat_reports) ?></strong><span>reports on file</span></div>
            <div><strong><?= number_format($stat_targets) ?></strong><span>numbers &amp; sites tracked</span></div>
            <div><strong><?= number_format($stat_actioned) ?></strong><span>cases actioned by partners</span></div>
        </div>

        <!-- Public lookup: no sign-in needed, because the single most
             useful thing a citizen can do is check a number BEFORE
             they send money. -->
        <form class="quick-lookup" method="get" action="lookup.php" role="search">
            <label for="quick-q">Check a number, website or account before you trust it</label>
            <div class="quick-lookup-row">
                <input type="text" id="quick-q" name="q" placeholder="e.g. 7123 4567 or quickcash-png.com" autocomplete="off" required>
                <button type="submit" class="btn btn-primary btn-lg">Check it</button>
            </div>
        </form>
        <div class="landing-trends-link">
            <a href="trends.php">See current scam trends</a>
        </div>

        <div class="how-it-works">
            <div class="how-step">
                <div class="how-num how-num--public">1</div>
                <div class="how-text"><strong>A citizen reports</strong> a scam number, website, or account they encountered.</div>
            </div>
            <div class="how-arrow" aria-hidden="true">&rarr;</div>
            <div class="how-step">
                <div class="how-num how-num--analyst">2</div>
                <div class="how-text"><strong>A Triage Officer verifies it</strong>, checking whether other people reported the same thing.</div>
            </div>
            <div class="how-arrow" aria-hidden="true">&rarr;</div>
            <div class="how-step">
                <div class="how-num how-num--partner">3</div>
                <div class="how-text"><strong>A Containment Partner acts</strong> &mdash; blocking a number, freezing an account, or delisting a scheme.</div>
            </div>
        </div>

        <div class="section-label" id="portals">Choose the portal that matches who you are</div>

        <div class="portal-cards-v2">
            <a class="portal-card-v2 acc-public" href="verify.php?role=citizen">
                <div class="pc-icon pc-icon--public">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 21c-4-3.2-7-6.8-7-11a7 7 0 0 1 14 0c0 4.2-3 7.8-7 11Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.4" stroke="currentColor" stroke-width="1.7"/></svg>
                </div>
                <div class="pc-title">Report a Scam</div>
                <div class="pc-who">For any citizen who encountered a scam</div>
                <ul class="pc-bullets">
                    <li>Submit a report in a few minutes</li>
                    <li>Track what happens to your report</li>
                    <li>See if a number or site was already reported</li>
                </ul>
                <span class="pc-cta btn btn-lg">Start a report</span>
            </a>

            <a class="portal-card-v2 acc-analyst" href="verify.php?role=analyst">
                <div class="pc-icon pc-icon--analyst">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M9 11l2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg>
                </div>
                <div class="pc-title">Verify &amp; Triage Reports</div>
                <div class="pc-who">For staff who confirm reports are real</div>
                <ul class="pc-bullets">
                    <li>Work a risk-ranked triage queue</li>
                    <li>Confirm patterns across multiple reports</li>
                    <li>Escalate, refer to RPNGC, and export evidence</li>
                </ul>
                <span class="pc-cta btn btn-lg">Sign in to triage</span>
            </a>

            <a class="portal-card-v2 acc-partner" href="verify.php?role=partner">
                <div class="pc-icon pc-icon--partner">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3l7 3v6c0 4.6-3 8.4-7 9.5C8 20.4 5 16.6 5 12V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                </div>
                <div class="pc-title">Take Action on Cases</div>
                <div class="pc-who">For telcos, banks, or regulator staff</div>
                <ul class="pc-bullets">
                    <li>See only cases escalated to your organisation</li>
                    <li>Block, freeze, or delist as appropriate</li>
                    <li>Record the outcome for the audit trail</li>
                </ul>
                <span class="pc-cta btn btn-lg">Sign in to act</span>
            </a>
        </div>
    </div>

    <div class="login-footer">
        <strong>DPS Net</strong> aggregates citizen reports for review. It does not make legal findings.<br>
        For emergencies, contact RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>.
        <a href="about.php">About</a> &middot;
        <a href="how-it-works.php">How it works</a> &middot;
        <a href="faq.php">FAQ</a> &middot;
        <a href="contact.php">Contact</a> &middot;
        <a href="privacy.php">Privacy</a>
    </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
