<?php
// ============================================================
// DPS Net — health monitor (§4b)
//
// health.php exists but nothing calls it on its own. This script
// does: hit it, and if it reports unhealthy (or is unreachable at
// all), POST a short alert to MONITORING_WEBHOOK_URL (a Slack
// incoming-webhook URL is enough -- this sends {"text": "..."}
// which Slack renders directly; most other chat webhooks accept
// the same shape or something close to it).
//
// CLI-invokable only. Run every few minutes via cron.
// If MONITORING_WEBHOOK_URL isn't set, this still checks and logs
// to stdout/app_log, it just can't page anyone -- useful in a demo
// or dev environment with no webhook configured yet.
// ============================================================

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('DPS_NET', true);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

$health_url = getenv('HEALTH_CHECK_URL') ?: 'http://127.0.0.1:8080/health.php';
$webhook_url = getenv('MONITORING_WEBHOOK_URL') ?: null;

function fetch_health($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body, $err];
}

function send_webhook($url, $text) {
    if (!$url) return false;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['text' => $text]),
    ]);
    curl_exec($ch);
    $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) < 400;
    curl_close($ch);
    return $ok;
}

[$code, $body, $err] = fetch_health($health_url);
$json = $body ? json_decode($body, true) : null;
$status = $json['status'] ?? null;

$is_healthy = ($code === 200 && $status === 'healthy');

if ($is_healthy) {
    echo "OK: $health_url reports healthy.\n";
    exit(0);
}

$reason = $err
    ? "unreachable ($err)"
    : "HTTP $code, status=" . ($status ?? 'unknown') . ($body ? ' body=' . substr($body, 0, 500) : '');

$message = sprintf(
    ":rotating_light: DPS Net health check FAILED\nEndpoint: %s\nReason: %s\nTime (UTC): %s",
    $health_url, $reason, now_dt()
);

fwrite(STDERR, "UNHEALTHY: $reason\n");
app_log('CRITICAL health_monitor: ' . $reason);
log_security_event('health_check_failed', 'critical', null, $reason);

if ($webhook_url) {
    $sent = send_webhook($webhook_url, $message);
    echo $sent ? "Alert sent to monitoring webhook.\n" : "Alert webhook call FAILED (see logs).\n";
} else {
    echo "MONITORING_WEBHOOK_URL not set -- alert logged locally only.\n";
}

exit(1);
