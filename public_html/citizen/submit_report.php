<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
$u = require_role('citizen');

require_post('index.php?tab=submit');
require_csrf();

// ---------- Validation ----------
$raw_target  = trim((string)($_POST['target'] ?? ''));
$scam_type   = trim((string)($_POST['scam_type'] ?? ''));
$channel     = trim((string)($_POST['channel'] ?? 'Other'));
$description = trim((string)($_POST['description'] ?? ''));
$consent     = !empty($_POST['consent']);

// A bare (float) cast silently truncates at the first non-digit character,
// so "5,000" -- a very natural way to write a Kina amount -- was being
// saved as 5 instead of 5000 with no error at all. Strip thousands
// separators and an optional "K" prefix first, and reject anything that
// still isn't a clean number rather than guessing.
$amount_raw   = trim((string)($_POST['amount_lost'] ?? '0'));
$amount_clean = str_replace([',', ' ', 'K', 'k'], '', $amount_raw);
$amount_lost  = ($amount_clean !== '' && is_numeric($amount_clean)) ? (float)$amount_clean : -1.0;

$errors = [];

if ($raw_target === '')                          $errors[] = 'Enter the number, website or account that contacted you.';
if (str_len($raw_target) > MAX_TARGET_LEN)       $errors[] = 'That target is too long.';
if (!in_array($scam_type, scam_types(), true))   $errors[] = 'Choose a scam type from the list.';
if (!in_array($channel, report_channels(), true)) $channel = 'Other';
if ($description === '')                         $errors[] = 'Describe what happened.';
if (str_len($description) > MAX_DESCRIPTION_LEN) $errors[] = 'Your description is longer than the allowed limit.';
if ($amount_lost < 0 || $amount_lost > 100000000) $errors[] = 'Enter a valid amount, or leave it at 0.';
if (!$consent)                                   $errors[] = 'Please confirm the declaration before submitting.';

$target = normalize_target($raw_target);
if ($target === '' && !$errors)                  $errors[] = 'That target could not be read. Check it and try again.';

if ($errors) {
    flash_set(implode(' ', $errors), 'error');
    redirect('index.php?tab=submit');
}

// ---------- Abuse control ----------
$limit = rate_limit_hit('submit|' . $u['national_id'], RATE_SUBMIT_MAX, RATE_SUBMIT_WINDOW);
if (!$limit['allowed']) {
    log_security_event('submit_rate_limited', 'warning', $u['national_id'],
        'Exceeded ' . RATE_SUBMIT_MAX . ' submissions per hour');
    flash_set('You have submitted a lot of reports in a short time. Please wait a while before submitting more.', 'error');
    redirect('index.php?tab=my_reports');
}

// ---------- Persist ----------
$pdo  = db();
$now  = now_dt();
$type = classify_target($raw_target);
$display = display_target($target);

$pdo->beginTransaction();
try {
    $existing = db_one('SELECT * FROM targets WHERE target = ?', [$target]);
    $count    = $existing ? (int)$existing['report_count'] + 1 : 1;
    $total_loss = ($existing ? (float)$existing['total_loss'] : 0) + $amount_lost;

    $days_active = 0;
    if ($existing) {
        $first = strtotime($existing['first_seen'] . ' UTC');
        if ($first) $days_active = (int)floor((time() - $first) / 86400);
    }
    $risk = calculate_risk_score($scam_type, $count, $total_loss, $days_active);

    $st = $pdo->prepare('INSERT INTO reports
        (citizen_id, citizen_name, target, target_display, target_type, scam_type, channel,
         description, amount_lost, risk_score, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,\'Submitted\',?,?)');
    $st->execute([$u['national_id'], $u['name'], $target, $display, $type, $scam_type, $channel,
                  $description, $amount_lost, $risk, $now, $now]);

    $report_id = (int)$pdo->lastInsertId();
    $reference = report_reference($report_id);
    $pdo->prepare('UPDATE reports SET reference = ? WHERE id = ?')->execute([$reference, $report_id]);

    $pdo->prepare('INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                   VALUES (?,?,?,\'Submitted report\',NULL,?)')
        ->execute([$report_id, $u['name'], 'citizen', $now]);

    if ($existing) {
        // The canonical target key means a number typed with or without a
        // "+" lands on the SAME registry row (the fix for UT-03 / DB-04).
        //
        // target_display is first-seen-wins: it is set once, when the
        // target is first created, and never overwritten by a later
        // report. Without a rule here, whichever citizen happened to file
        // the most recent report against a number decided how everyone
        // else sees it rendered -- arbitrary, and it made the same number
        // look like two different things in the registry depending only
        // on submission order. First-seen is the simplest rule that gives
        // a stable, reproducible answer.
        //
        // A target closed by a prior escalation reopens on a fresh
        // report. Closed means "contained as of the last report we knew
        // about" -- it is not a claim that the number stopped being used.
        // A new citizen report is direct evidence that isn't true, so the
        // target goes back to Submitted for triage to re-assess. This is
        // the one place that decides that; nothing else may flip
        // targets.status to Submitted on this path (see report_audit note
        // below for the enforced trail).
        $reopening = $existing['status'] === 'Closed';
        $new_status = $reopening ? 'Submitted' : $existing['status'];
        $pdo->prepare('UPDATE targets SET report_count = ?, risk_score = ?, total_loss = ?,
                              last_seen = ?, status = ? WHERE target = ?')
            ->execute([$count, $risk, $total_loss, $now, $new_status, $target]);
        if ($reopening) {
            $pdo->prepare("INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at)
                           VALUES (?,'System','system','Target reopened',
                           'A new report against this previously closed target moved it back to Submitted for re-triage.',?)")
                ->execute([$report_id, $now]);
        }
    } else {
        $pdo->prepare('INSERT INTO targets
            (target, target_display, target_type, scam_type, status, report_count, risk_score, total_loss, first_seen, last_seen)
            VALUES (?,?,?,?,\'Submitted\',1,?,?,?,?)')
            ->execute([$target, $display, $type, $scam_type, $risk, $amount_lost, $now, $now]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

app_log('INFO report ' . $reference . ' created for target ' . $target . ' risk=' . $risk);

redirect('confirmation.php?ref=' . urlencode($reference));
