<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

// ---------------------------------------------------------
// Is this request over HTTPS?
// ---------------------------------------------------------
function is_https() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') return true;  // behind a proxy
    return false;
}

// ---------------------------------------------------------
// Response security headers. v1 sent none, so the application
// relied entirely on the browser's defaults.
// ---------------------------------------------------------
function send_security_headers() {
    if (headers_sent()) return;

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');

    // Reports can contain sensitive personal detail; never let an
    // intermediary or the browser cache an authenticated page.
    if (!empty($_SESSION['user'])) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
    }

    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    header(
        "Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self'; " .
        "style-src 'self'; " .
        "font-src 'self'; " .
        "img-src 'self' data:; " .
        "connect-src 'self'; " .
        "form-action 'self'; " .
        "frame-ancestors 'none'; " .
        "base-uri 'self'; " .
        "object-src 'none'"
    );
    header_remove('X-Powered-By');
}

// ---------------------------------------------------------
// Session start with hardened cookie flags plus idle and
// absolute timeouts. v1 used PHP defaults throughout.
// ---------------------------------------------------------
function start_secure_session() {
    if (session_status() !== PHP_SESSION_NONE) return;

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();

    $now = time();

    if (!empty($_SESSION['user'])) {
        $started = $_SESSION['auth_started_at'] ?? $now;
        $seen    = $_SESSION['last_seen_at']    ?? $now;

        if ($now - $seen > SESSION_IDLE_SECONDS) {
            destroy_session();
            session_start();
            flash_set('You were signed out after 30 minutes of inactivity.', 'error');
            return;
        }
        if ($now - $started > SESSION_MAX_SECONDS) {
            destroy_session();
            session_start();
            flash_set('Your session reached its maximum length. Please verify again.', 'error');
            return;
        }
        $_SESSION['last_seen_at'] = $now;
    }
}

function destroy_session() {
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---------------------------------------------------------
// CSRF
// ---------------------------------------------------------
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_valid() {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf() {
    if (!csrf_valid()) {
        log_security_event('csrf_rejected', 'warning',
            $_SESSION['user']['national_id'] ?? null,
            'Rejected POST to ' . ($_SERVER['SCRIPT_NAME'] ?? '?'));
        http_response_code(419);
        render_error_page(
            'Session expired',
            'Your form session expired or could not be verified. Please go back, reload the page and try again.'
        );
    }
}

// ---------------------------------------------------------
// Client IP, stored only as a salted hash so the event log is
// useful for abuse detection without retaining raw addresses.
// ---------------------------------------------------------
function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

function ip_hash() {
    $salt = defined('DPS_NET') ? (client_config('security.ip_salt') ?: 'dpsnet|change-me') : 'dpsnet|change-me';
    return substr(hash('sha256', $salt . '|' . client_ip()), 0, 32);
}

// ---------------------------------------------------------
// Rate limiting, backed by the database so it survives across
// worker processes.
// ---------------------------------------------------------
// Read the bucket WITHOUT consuming from it.
function rate_limit_check($key, $max, $window_seconds) {
    $bucket = substr(hash('sha256', $key), 0, 40);
    $row = db_one('SELECT hits, window_start FROM rate_limits WHERE bucket = ?', [$bucket]);
    if (!$row) return true;
    if ((time() - (int)$row['window_start']) >= $window_seconds) return true;
    return (int)$row['hits'] < $max;
}

// Clear a bucket, e.g. after a successful sign-in.
function rate_limit_clear($key) {
    $bucket = substr(hash('sha256', $key), 0, 40);
    db()->prepare('DELETE FROM rate_limits WHERE bucket = ?')->execute([$bucket]);
}

function rate_limit_hit($key, $max, $window_seconds) {
    $pdo    = db();
    $bucket = substr(hash('sha256', $key), 0, 40);
    $now    = time();

    $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = ?');
    $stmt->execute([$bucket]);
    $row = $stmt->fetch();

    if (!$row || ($now - (int)$row['window_start']) >= $window_seconds) {
        $pdo->prepare('INSERT INTO rate_limits (bucket, hits, window_start) VALUES (?,1,?)
                       ON CONFLICT(bucket) DO UPDATE SET hits = 1, window_start = excluded.window_start')
            ->execute([$bucket, $now]);
        return ['allowed' => true, 'remaining' => $max - 1, 'retry_after' => 0];
    }

    $hits = (int)$row['hits'] + 1;
    $pdo->prepare('UPDATE rate_limits SET hits = ? WHERE bucket = ?')->execute([$hits, $bucket]);

    if ($hits > $max) {
        return [
            'allowed'     => false,
            'remaining'   => 0,
            'retry_after' => $window_seconds - ($now - (int)$row['window_start']),
        ];
    }
    return ['allowed' => true, 'remaining' => $max - $hits, 'retry_after' => 0];
}

// ---------------------------------------------------------
// Security event logging: to the database for the analyst view,
// and to a file outside the document root for operations.
// ---------------------------------------------------------
function log_security_event($event, $severity = 'info', $actor = null, $detail = null) {
    try {
        db()->prepare('INSERT INTO security_events (event, severity, actor, ip_hash, detail, created_at)
                       VALUES (?,?,?,?,?,?)')
            ->execute([$event, $severity, $actor, ip_hash(), $detail, now_dt()]);
    } catch (Throwable $e) {
        // Logging must never take the request down.
    }
    app_log(strtoupper($severity) . ' ' . $event . ' actor=' . ($actor ?? '-') . ' ' . ($detail ?? ''));
}

function app_log($line) {
    if (!is_dir(LOG_DIR)) @mkdir(LOG_DIR, 0770, true);
    @file_put_contents(
        LOG_DIR . '/app-' . gmdate('Y-m-d') . '.log',
        '[' . now_dt() . '] ' . $line . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

// ---------------------------------------------------------
// Friendly, non-leaking error page
// ---------------------------------------------------------
function render_error_page($title, $message, $code = null) {
    if ($code !== null && !headers_sent()) http_response_code($code);
    $t = h($title); $m = h($message);
    echo <<<HTML
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$t} — DPS Net</title>
<style>
body{margin:0;background:#0B0B0D;color:#E4E4E7;font-family:ui-sans-serif,-apple-system,'Segoe UI',Roboto,sans-serif;
display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px}
.card{max-width:520px;background:#141417;border:1px solid #27272A;border-radius:8px;padding:32px}
h1{font-size:20px;font-weight:600;margin:0 0 12px}p{color:#A1A1AA;line-height:1.6;margin:0 0 16px}
a{color:#F97316;text-decoration:none}
</style></head><body><div class="card"><h1>{$t}</h1><p>{$m}</p>
<p><a href="/index.php">Return to the DPS Net home page</a></p></div></body></html>
HTML;
    exit;
}
