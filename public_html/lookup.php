<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$raw = trim((string)($_GET['q'] ?? ''));
$result = null;
$canonical = '';

if ($raw !== '') {
    if (str_len($raw) > MAX_TARGET_LEN) $raw = str_cut($raw, MAX_TARGET_LEN);
    $canonical = normalize_target($raw);
    $result = db_one('SELECT target, target_display, target_type, scam_type, status,
                             report_count, risk_score, first_seen, last_seen
                      FROM targets WHERE target = ?', [$canonical]);
    if ($result && $result['status'] === 'Closed') {
        $latest = db_one("SELECT outcome FROM reports WHERE target = ? AND status = 'Closed'
                           ORDER BY closed_at DESC, updated_at DESC LIMIT 1", [$canonical]);
        $result['outcome'] = $latest['outcome'] ?? null;
    }
}

$page_title = 'Check a number or website — DPS Net';
$active_page = 'lookup';
require APP_ROOT . '/app/views/public_header.php';
?>

<article class="site-content">
  <h1 class="site-page-title">Check before you trust</h1>
  <p class="site-lede">Look up a phone number, website or account against the national scam register. No sign-in required.</p>

  <form method="get" action="lookup.php" role="search">
    <div class="field">
      <label for="q">Phone number, website or account</label>
      <input type="text" id="q" name="q" class="mono" value="<?= h($raw) ?>" placeholder="e.g. 7123 4567 or quickcash-png.com" autocomplete="off" maxlength="120" required>
    </div>
    <div class="verify-actions">
      <button type="submit" class="btn btn-primary btn-lg btn-block">Check it</button>
    </div>
  </form>

  <?php if ($raw !== ''): ?>
    <div class="search-result">
      <?php if ($result): ?>
        <div class="target mono"><?= h($result['target_display']) ?></div>
        <p class="lookup-p">
          This <?= h($result['target_type'] === 'phone' ? 'number' : ($result['target_type'] === 'domain' ? 'website' : 'account')) ?>
          has <strong><?= (int)$result['report_count'] ?></strong>
          report<?= (int)$result['report_count'] === 1 ? '' : 's' ?> on file and is currently
          <?php $disp = citizen_status_display($result['status'], $result['outcome'] ?? null); ?>
          <span class="badge <?= $disp['class'] ?>"><?= h($disp['label']) ?></span>.
        </p>
        <p class="lookup-p">
          Risk assessment:
          <span class="badge <?= risk_class((int)$result['risk_score']) ?>"><?= h(risk_band((int)$result['risk_score'])) ?></span>
          &middot; most reported as <strong><?= h($result['scam_type']) ?></strong>
        </p>
        <div class="lookup-meta">
          First reported <?= h(fmt_date($result['first_seen'])) ?> &middot; last reported <?= h(fmt_date($result['last_seen'])) ?>
        </div>
        <div class="callout callout-warn lookup-callout">
          Do not send money or share codes with this contact. If you have already paid,
          contact your bank or mobile money provider immediately, and RPNGC on <?= h(RPNGC_EMERGENCY) ?>.
        </div>
      <?php else: ?>
        <div>No reports found for <span class="mono"><?= h($canonical) ?></span>.</div>
        <div class="callout lookup-callout">
          No record is not the same as safe &mdash; it may simply be new. If something feels wrong,
          <a href="verify.php?role=citizen">submit a report</a> so others can be warned.
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</article>

<?php require APP_ROOT . '/app/views/public_footer.php'; ?>