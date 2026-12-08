<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$where = '';
$params = [];
if ($q !== '') {
    $canonical = normalize_target($q);
    $where = 'WHERE target LIKE ? OR target_display LIKE ? OR scam_type LIKE ?';
    $params = ['%' . $canonical . '%', '%' . $q . '%', '%' . $q . '%'];
}

$total = (int)db_val('SELECT COUNT(*) FROM targets ' . $where, $params);
$targets = db_all(
    "SELECT target, target_display, target_type, scam_type, status, report_count, risk_score, first_seen, last_seen,
            (SELECT r.outcome FROM reports r WHERE r.target = targets.target AND r.status = 'Closed'
              ORDER BY r.closed_at DESC, r.updated_at DESC LIMIT 1) AS outcome
       FROM targets {$where}
       ORDER BY risk_score DESC, report_count DESC
       LIMIT {$per_page} OFFSET {$offset}",
    $params
);
$total_pages = max(1, (int)ceil($total / $per_page));

$page_title = 'Reported scams — DPS Net';
$active_page = 'scams';
require APP_ROOT . '/app/views/public_header.php';
?>

<article class="site-content">
  <h1 class="site-page-title">Reported scam register</h1>
  <p class="site-lede">Numbers, websites and accounts that citizens have reported. Aggregate information only — no reporter identities are published.</p>

  <form method="get" action="scams.php" role="search" class="inline-form" style="margin-bottom: var(--space-6);">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Search a number, website or scam type" autocomplete="off" style="flex:1; min-width:0;">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($q !== ''): ?>
      <a class="btn btn-default" href="scams.php">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (!$targets): ?>
    <div class="callout">No reported targets match your search yet.</div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="card-table">
        <thead>
          <tr>
            <th scope="col">Target</th>
            <th scope="col">Type</th>
            <th scope="col">Scam category</th>
            <th scope="col" class="num">Reports</th>
            <th scope="col">Risk</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($targets as $t): $score = (int)$t['risk_score']; $d = citizen_status_display($t['status'], $t['outcome'] ?? null); ?>
            <tr>
              <td class="card-title-cell mono-cell" data-label="Target"><?= h(display_target($t['target'])) ?></td>
              <td data-label="Type"><?= h(ucfirst($t['target_type'])) ?></td>
              <td data-label="Category"><?= h($t['scam_type']) ?></td>
              <td data-label="Reports" class="num"><?= (int)$t['report_count'] ?></td>
              <td data-label="Risk">
                <span class="badge <?= risk_class($score) ?>"><?= h(risk_band($score)) ?></span>
                <span class="text-muted-sm"><?= $score ?>/100</span>
              </td>
              <td data-label="Status"><span class="badge <?= $d['class'] ?>"><?= h($d['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($total_pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <a href="scams.php?q=<?= urlencode($q) ?>&page=<?= $i ?>"<?= $i === $page ? ' class="current"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>

  <div class="callout callout-warn" style="margin-top: var(--space-6);">
    Not listed here does not mean safe — a scam may simply be new. If something feels wrong,
    <a href="verify.php?role=citizen">file a report</a> so others can be warned. DPS Net does not make legal findings.
  </div>
</article>

<?php require APP_ROOT . '/app/views/public_footer.php'; ?>