<?php
// ============================================================
// DPS Net — retention sweep (§2 of the production-hardening brief)
//
// CLI-invokable ONLY. Deleting citizen data is a privileged,
// irreversible action; it must never be reachable by URL, and
// it must always leave a record of itself in security_events --
// "who deleted my data and when" is exactly the question this
// system exists to be able to answer about everyone else.
//
// Usage:
//   php app/retention_sweep.php
//
// Idempotent: rows already anonymized are skipped (anonymized=1),
// so running this twice in a row anonymizes zero additional rows
// on the second pass. Safe to run daily via cron (see deploy/).
// ============================================================

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('DPS_NET', true);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

ensure_database_ready();
$pdo = db();

$months = (int)RETENTION_MONTHS;
$now    = now_dt();

$reports_anonymized = 0;
$audit_rows_scrubbed = 0;
$rate_limit_rows_pruned = 0;

$pdo->beginTransaction();
try {
    // ------------------------------------------------------
    // 1. Find reports closed more than RETENTION_MONTHS ago that
    //    have not already been anonymized.
    // ------------------------------------------------------
    $stmt = $pdo->prepare(
        "SELECT id, citizen_id, citizen_name FROM reports
         WHERE status = 'Closed' AND anonymized = 0
           AND closed_at IS NOT NULL
           AND closed_at < ?"
    );
    $stmt->execute([utc_months_ago($months)]);
    $due = $stmt->fetchAll();

    $anonName = 'Anonymized citizen';
    $anonId   = 'ANONYMIZED';

    foreach ($due as $report) {
        // ---- 2. Anonymize the report row itself ----
        // Aggregate shape (target, scam_type, status timeline, risk
        // score, amount_lost) is preserved on purpose: pattern
        // detection across reports is the whole point of the
        // registry, and none of that is citizen-identifying once
        // the name and national ID are gone.
        $pdo->prepare(
            "UPDATE reports SET citizen_name = ?, citizen_id = ?, anonymized = 1 WHERE id = ?"
        )->execute([$anonName, $anonId, $report['id']]);
        $reports_anonymized++;

        // ---- 3. Scrub citizen-identifying free text from the
        //         audit trail, but keep the entries themselves so
        //         the timeline still reconstructs. ----
        $auditRows = $pdo->prepare(
            "SELECT id, actor, actor_role, note FROM report_audit
             WHERE report_id = ? AND actor_role = 'citizen'"
        );
        $auditRows->execute([$report['id']]);
        foreach ($auditRows->fetchAll() as $row) {
            $needsScrub = $row['actor'] !== $anonName || $row['note'] !== null;
            if (!$needsScrub) continue;
            $pdo->prepare(
                "UPDATE report_audit SET actor = ?, note = ? WHERE id = ?"
            )->execute([
                $anonName,
                $row['note'] !== null
                    ? 'Note redacted by the retention sweep (report closed over ' . $months . ' months ago).'
                    : null,
                $row['id'],
            ]);
            $audit_rows_scrubbed++;
        }
    }

    // ------------------------------------------------------
    // 4. Prune expired rate-limit buckets. A bucket outlives its
    //    own usefulness the moment its window closes; the largest
    //    configured window decides how long to keep any of them.
    // ------------------------------------------------------
    $max_window_seconds = max(
        defined('RATE_LOGIN_WINDOW')  ? RATE_LOGIN_WINDOW  : 0,
        defined('RATE_SUBMIT_WINDOW') ? RATE_SUBMIT_WINDOW : 0,
        24 * 60 * 60 // safe default if neither constant is defined
    );
    $cutoff = time() - $max_window_seconds;
    $pruneStmt = $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ?');
    $pruneStmt->execute([$cutoff]);
    $rate_limit_rows_pruned = $pruneStmt->rowCount();

    // ------------------------------------------------------
    // 5. Audit trail entry for the sweep itself.
    // ------------------------------------------------------
    $detail = sprintf(
        'reports_anonymized=%d audit_rows_scrubbed=%d rate_limit_rows_pruned=%d retention_months=%d',
        $reports_anonymized, $audit_rows_scrubbed, $rate_limit_rows_pruned, $months
    );
    $pdo->prepare(
        'INSERT INTO security_events (event, severity, actor, ip_hash, detail, created_at)
         VALUES (?,?,?,?,?,?)'
    )->execute(['retention_sweep', 'info', 'system', null, $detail, $now]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Retention sweep FAILED: ' . $e->getMessage() . PHP_EOL);
    app_log('CRITICAL retention_sweep failed: ' . $e->getMessage());
    exit(1);
}

// ------------------------------------------------------
// 6. Summary to stdout, for cron logging.
// ------------------------------------------------------
printf(
    "Retention sweep complete (%s UTC)\n  Reports anonymized:        %d\n  Audit notes scrubbed:      %d\n  Rate-limit rows pruned:    %d\n  Retention window:          %d months\n",
    $now, $reports_anonymized, $audit_rows_scrubbed, $rate_limit_rows_pruned, $months
);
