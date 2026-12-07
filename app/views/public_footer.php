<?php if (!defined('DPS_NET')) { http_response_code(404); exit; } ?>
  </div>
</main>
<footer class="site-footer">
  <div class="site-container">
    <div class="site-footer-inner">
      <div class="site-footer-brand"><strong><?= h(APP_NAME) ?></strong> aggregates citizen reports for review. It does not make legal findings.</div>
      <nav class="site-footer-links" aria-label="Footer">
        <a href="<?= h(base_path()) ?>about.php">About</a>
        <a href="<?= h(base_path()) ?>how-it-works.php">How it works</a>
        <a href="<?= h(base_path()) ?>faq.php">FAQ</a>
        <a href="<?= h(base_path()) ?>contact.php">Contact</a>
        <a href="<?= h(base_path()) ?>privacy.php">Privacy</a>
        <a href="<?= h(base_path()) ?>lookup.php">Check a number</a>
      </nav>
      <div class="site-footer-meta">Reports retained for <?= (int)RETENTION_MONTHS ?> months &middot; For emergencies, RPNGC <?= h(RPNGC_EMERGENCY) ?>.</div>
    </div>
  </div>
</footer>
<script src="<?= h(base_path()) ?>assets/theme-toggle.js"></script>
</body>
</html>