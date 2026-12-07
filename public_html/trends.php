<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

// Public, unauthenticated, aggregate-only — same disclosure boundary as
// lookup.php: counts, categories and already-public target listings,
// never a reporter's name, ID, national ID, or free-text report body.

$since_6mo = utc_months_ago(6);

$by_type = db_all(
    "SELECT scam_type, COUNT(*) c, COALESCE(SUM(amount_lost),0) lost
       FROM reports WHERE created_at >= ? GROUP BY scam_type ORDER BY c DESC",
    [$since_6mo]
);
$max_type = 1;
foreach ($by_type as $row) { $max_type = max($max_type, (int)$row['c']); }

$by_channel = db_all(
    "SELECT channel, COUNT(*) c FROM reports WHERE created_at >= ? GROUP BY channel ORDER BY c DESC",
    [$since_6mo]
);

// Monthly volume, oldest to newest. Every one of the last 6 calendar
// months gets a column -- a month with no reports is a real zero, and
// leaving it out would make a trend look flatter than it is.
$monthly_raw = db_all(
    "SELECT strftime('%Y-%m', created_at) ym, COUNT(*) c
       FROM reports WHERE created_at >= ? GROUP BY ym ORDER BY ym ASC",
    [$since_6mo]
);
$month_counts = [];
foreach ($monthly_raw as $row) { $month_counts[$row['ym']] = (int)$row['c']; }
$monthly = [];
$this_ym = gmdate('Y-m');
for ($i = 5; $i >= 0; $i--) {
    $ym = gmdate('Y-m', strtotime('first day of -' . $i . ' months', strtotime(gmdate('Y-m-01'))));
    $monthly[] = ['ym' => $ym, 'c' => $month_counts[$ym] ?? 0, 'partial' => ($ym === $this_ym)];
}
$max_month = 1;
foreach ($monthly as $row) { $max_month = max($max_month, $row['c']); }

// Change vs the previous month. The current month is still in progress,
// so comparing it with a full month would always look like a drop; compare
// the two most recent COMPLETE months instead.
$last_full = $monthly[4]['c'];
$prev_full = $monthly[3]['c'];
$delta_pct = $prev_full > 0 ? round(($last_full - $prev_full) / $prev_full * 100) : null;

// Already individually disclosed via lookup.php for anyone who queries
// that specific number/site — this just surfaces the current top of
// the same public register as a bulletin instead of one-at-a-time.
$top_targets = db_all(
    "SELECT t.target_display, t.target_type, t.scam_type, t.status, t.report_count, t.risk_score,
            (SELECT r.outcome FROM reports r WHERE r.target = t.target AND r.status = 'Closed'
              ORDER BY r.closed_at DESC, r.updated_at DESC LIMIT 1) AS outcome
       FROM targets t ORDER BY t.risk_score DESC, t.report_count DESC LIMIT 8"
);
$critical_targets = 0;
foreach ($top_targets as $t) { if ((int)$t['risk_score'] >= 70) $critical_targets++; }

$total_6mo = (int)db_val("SELECT COUNT(*) FROM reports WHERE created_at >= ?", [$since_6mo]);
$blocked_6mo = (int)db_val(
    "SELECT COUNT(*) FROM escalations WHERE status IN ('Blocked/Suspended','Resolved') AND created_at >= ?",
    [$since_6mo]
);
$lost_6mo = (float)db_val("SELECT COALESCE(SUM(amount_lost),0) FROM reports WHERE created_at >= ?", [$since_6mo]);
$loss_reports = (int)db_val("SELECT COUNT(*) FROM reports WHERE created_at >= ? AND amount_lost > 0", [$since_6mo]);

function month_label($ym) {
    $ts = strtotime($ym . '-01');
    return $ts ? date('M', $ts) : $ym;
}
function share_pct($n, $total) {
    return $total > 0 ? (int)round($n / $total * 100) : 0;
}
$period_label = month_label($monthly[0]['ym']) . ' – ' . month_label($monthly[5]['ym']) . ' ' . gmdate('Y');
$top_type = $by_type[0]['scam_type'] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Scam trends — DPS Net</title>
<meta name="description" content="Aggregate scam-reporting trends from DPS Net: no individual reporter or target detail beyond what is already public via the lookup tool.">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/tokens.css?v=11">
<link rel="stylesheet" href="assets/theme-light.css?v=11">
<link rel="stylesheet" href="assets/theme-dark.css?v=11">
<?= client_theme_style() ?>
<link rel="stylesheet" href="assets/style.css?v=11">
<script src="assets/theme-init.js"></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<button type="button" class="theme-toggle floating" id="theme-toggle" aria-pressed="false" aria-label="Switch to Night mode">
    <svg class="tt-icon-light" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.5v2.4M12 19.1v2.4M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.4M19.1 12h2.4M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
    <svg class="tt-icon-dark" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
    <span class="tt-label">Day mode</span>
</button>

<div class="trends-page">
  <a class="back-link" href="index.php">&larr; Back to DPS Net</a>

  <header class="tr-head">
      <div>
          <h1 class="tr-title">Scam trends</h1>
          <p class="page-sub">Aggregate figures from the public register. No reporter name, national ID or report text is ever shown here.</p>
      </div>
      <span class="tr-period"><?= h($period_label) ?> &middot; last 6 months</span>
  </header>

  <section class="tr-kpis" aria-label="Headline figures">
      <div class="tr-kpi">
          <div class="tr-kpi-label">Reports filed</div>
          <div class="tr-kpi-num"><?= number_format($total_6mo) ?></div>
          <div class="tr-kpi-sub">
              <?php if ($delta_pct === null): ?>
                  <?= $top_type ? 'Most reported: ' . h($top_type) : 'No reports yet' ?>
              <?php else: ?>
                  <span class="tr-delta <?= $delta_pct > 0 ? 'is-up' : ($delta_pct < 0 ? 'is-down' : '') ?>"><?= $delta_pct > 0 ? '&uarr; ' : ($delta_pct < 0 ? '&darr; ' : '') ?><?= abs($delta_pct) ?>%</span>
                  <?= h(month_label($monthly[4]['ym'])) ?> vs <?= h(month_label($monthly[3]['ym'])) ?>
              <?php endif; ?>
          </div>
      </div>
      <div class="tr-kpi">
          <div class="tr-kpi-label">Cases blocked or resolved</div>
          <div class="tr-kpi-num"><?= number_format($blocked_6mo) ?></div>
          <div class="tr-kpi-sub">Actioned by containment partners</div>
      </div>
      <div class="tr-kpi">
          <div class="tr-kpi-label">Reported loss</div>
          <div class="tr-kpi-num"><?= h(fmt_kina($lost_6mo)) ?></div>
          <div class="tr-kpi-sub">Self-declared, across <?= number_format($loss_reports) ?> report<?= $loss_reports === 1 ? '' : 's' ?></div>
      </div>
      <div class="tr-kpi">
          <div class="tr-kpi-label">Highest-risk targets</div>
          <div class="tr-kpi-num"><?= count($top_targets) ?></div>
          <div class="tr-kpi-sub"><?= $critical_targets ?> rated Critical</div>
      </div>
  </section>

  <div class="tr-grid">
      <section class="panel tr-card" aria-labelledby="tr-monthly-h">
          <h2 class="tr-card-title" id="tr-monthly-h">Reports per month</h2>
          <?php if ($total_6mo === 0): ?>
              <div class="text-muted-sm">No reports in this period.</div>
          <?php else: ?>
          <div class="tr-cols" role="img" aria-label="Column chart of reports per month">
              <?php foreach ($monthly as $row): $pct = $row['c'] > 0 ? max(4, round($row['c'] / $max_month * 100)) : 0; ?>
              <div class="tr-col<?= $row['partial'] ? ' is-partial' : '' ?>">
                  <span class="tr-col-value"><?= (int)$row['c'] ?></span>
                  <div class="tr-col-track"><div class="tr-col-bar pct-<?= (int)$pct ?>"></div></div>
                  <span class="tr-col-label"><?= h(month_label($row['ym'])) ?></span>
                  <span class="tr-col-note"><?= $row['partial'] ? 'so far' : '&nbsp;' ?></span>
              </div>
              <?php endforeach; ?>
          </div>
          <?php endif; ?>
      </section>

      <section class="panel tr-card" aria-labelledby="tr-channel-h">
          <h2 class="tr-card-title" id="tr-channel-h">How scams reach people</h2>
          <?php if (!$by_channel): ?>
              <div class="text-muted-sm">No reports in this period.</div>
          <?php else: ?>
          <div class="tr-stack" role="img" aria-label="Share of reports by channel">
              <?php foreach ($by_channel as $i => $row): ?>
                  <span class="tr-seg tr-c<?= min($i, 5) ?> pct-<?= share_pct((int)$row['c'], $total_6mo) ?>"></span>
              <?php endforeach; ?>
          </div>
          <ul class="tr-legend">
              <?php foreach ($by_channel as $i => $row): ?>
              <li>
                  <span class="tr-dot tr-c<?= min($i, 5) ?>"></span>
                  <span class="tr-legend-name"><?= h($row['channel']) ?></span>
                  <span class="tr-legend-val"><?= (int)$row['c'] ?> <span class="tr-legend-pct"><?= share_pct((int)$row['c'], $total_6mo) ?>%</span></span>
              </li>
              <?php endforeach; ?>
          </ul>
          <?php endif; ?>
      </section>
  </div>

  <section class="panel tr-card" aria-labelledby="tr-type-h">
      <h2 class="tr-card-title" id="tr-type-h">Reports by scam category</h2>
      <?php if (!$by_type): ?>
          <div class="text-muted-sm">No reports in this period.</div>
      <?php else: ?>
      <div class="tr-types">
          <div class="tr-types-head" aria-hidden="true">
              <span>Category</span><span></span><span>Reports</span><span>Share</span><span>Reported loss</span>
          </div>
          <?php foreach ($by_type as $row): ?>
          <div class="tr-type-row">
              <span class="tr-type-name"><?= h($row['scam_type']) ?></span>
              <div class="bar-track tr-track"><div class="bar-fill pct-<?= (int)round((int)$row['c'] / $max_type * 100) ?>"></div></div>
              <span class="tr-num"><?= (int)$row['c'] ?></span>
              <span class="tr-num tr-share"><?= share_pct((int)$row['c'], $total_6mo) ?>%</span>
              <span class="tr-num tr-loss"><?= (float)$row['lost'] > 0 ? h(fmt_kina($row['lost'])) : '&mdash;' ?></span>
          </div>
          <?php endforeach; ?>
      </div>
      <?php endif; ?>
  </section>

  <section class="panel tr-card" aria-labelledby="tr-targets-h">
      <h2 class="tr-card-title" id="tr-targets-h">Currently highest-risk targets</h2>
      <p class="text-muted-sm tr-card-sub">Same information as looking each one up individually on the <a href="lookup.php">number/website checker</a> — shown together here as a bulletin.</p>
      <?php if (!$top_targets): ?>
          <div class="text-muted-sm">No targets tracked yet.</div>
      <?php else: ?>
      <table class="tr-table">
          <thead>
              <tr>
                  <th scope="col">Target</th>
                  <th scope="col">Category</th>
                  <th scope="col" class="tr-r">Reports</th>
                  <th scope="col">Risk</th>
                  <th scope="col">Status</th>
              </tr>
          </thead>
          <tbody>
          <?php foreach ($top_targets as $t): $score = (int)$t['risk_score']; $d = citizen_status_display($t['status'], $t['outcome'] ?? null); ?>
              <tr>
                  <td data-label="Target">
                      <span class="mono tr-target"><?= h($t['target_display']) ?></span>
                      <span class="tr-target-type"><?= h(ucfirst($t['target_type'])) ?></span>
                  </td>
                  <td data-label="Category"><?= h($t['scam_type']) ?></td>
                  <td data-label="Reports" class="tr-r tr-num"><?= (int)$t['report_count'] ?></td>
                  <td data-label="Risk">
                      <div class="tr-risk">
                          <span class="badge <?= risk_class($score) ?>"><?= h(risk_band($score)) ?></span>
                          <span class="tr-meter" aria-hidden="true"><span class="tr-meter-fill <?= risk_class($score) ?> pct-<?= max(0, min(100, $score)) ?>"></span></span>
                          <span class="tr-num tr-score"><?= $score ?></span>
                      </div>
                  </td>
                  <td data-label="Status"><span class="badge <?= $d['class'] ?>"><?= h($d['label']) ?></span></td>
              </tr>
          <?php endforeach; ?>
          </tbody>
      </table>
      <?php endif; ?>
  </section>

  <div class="callout callout-warn">
      Seeing your number, website or account here is not a legal finding — it means citizens reported it. If a
      contact isn't listed, that isn't the same as safe; it may just be new. If something feels wrong,
      <a href="verify.php?role=citizen">file a report</a> so others can be warned.
  </div>

  <div class="login-footer">
      <strong>DPS Net</strong> &middot; <a href="lookup.php">Check a specific number or website</a> &middot; <a href="privacy.php">How your data is handled</a>
  </div>
</div>
<script src="assets/theme-toggle.js"></script>
</body>
</html>
