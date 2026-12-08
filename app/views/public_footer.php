<?php if (!defined('DPS_NET')) { http_response_code(404); exit; } ?>
  </div>
</main>
<footer class="site-footer">
  <div class="site-container">
    <div class="site-footer-grid">
      <div class="site-footer-brand">
        <a class="site-wordmark" href="<?= h(base_path()) ?>index.php">
          <span class="brand-mark"><img src="<?= h(base_path()) ?>assets/logo.svg" width="24" height="24" alt="" aria-hidden="true"></span>
          <span class="site-wordmark-text"><?= h(APP_NAME) ?></span>
        </a>
        <p>Papua New Guinea's shared platform for reporting scams, verifying them, and acting on them. Not an emergency service.</p>
      </div>
      <nav class="site-footer-col" aria-label="Product">
        <h4>Product</h4>
        <a href="<?= h(base_path()) ?>index.php">Home</a>
        <a href="<?= h(base_path()) ?>about.php">About</a>
        <a href="<?= h(base_path()) ?>how-it-works.php">How it works</a>
        <a href="<?= h(base_path()) ?>scams.php">Scam register</a>
        <a href="<?= h(base_path()) ?>trends.php">Scam trends</a>
        <a href="<?= h(base_path()) ?>lookup.php">Check a number</a>
      </nav>
      <nav class="site-footer-col" aria-label="Support">
        <h4>Support</h4>
        <a href="<?= h(base_path()) ?>contact.php">Contact</a>
        <a href="<?= h(base_path()) ?>privacy.php">Privacy &amp; data</a>
        <a href="<?= h(base_path()) ?>verify.php?role=citizen">Report a scam</a>
      </nav>
      <div class="site-footer-col">
        <h4>Emergency</h4>
        <p class="site-footer-emergency">If money has just left your account, contact your bank or mobile money provider first, then RPNGC on <strong><?= h(RPNGC_EMERGENCY) ?></strong>.</p>
        <p class="site-footer-meta">Reports retained for <?= (int)RETENTION_MONTHS ?> months after a case is closed.</p>
      </div>
    </div>
    <div class="site-footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= h(APP_NAME) ?>. Aggregates citizen reports for review; does not make legal findings.</span>
    </div>
  </div>
</footer>
<script src="<?= h(base_path()) ?>assets/theme-toggle.js"></script>
</body>
</html>