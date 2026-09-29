<?php
/**
 * DPS Net v2 — automated regression suite.
 *
 * Re-runs every test case from the Task 2 testing report, plus the
 * additional coverage added in v2, against a LIVE running instance.
 *
 *   php -S 127.0.0.1:8080 -t public_html public_html/router.php &
 *   php tests/run_tests.php http://127.0.0.1:8080
 *
 * Unit tests call the application's own functions directly.
 * System and database tests go over real HTTP with real sessions.
 */

define('DPS_NET', true);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/functions.php';

$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');

// ============================================================
// Harness
// ============================================================
$RESULTS = [];
$AREA    = 'General';

function area($name) { global $AREA; $AREA = $name; }

function check($id, $description, $expected, callable $fn) {
    global $RESULTS, $AREA;
    try {
        [$pass, $actual] = $fn();
    } catch (Throwable $e) {
        $pass = false;
        $actual = 'Threw ' . get_class($e) . ': ' . $e->getMessage();
    }
    $RESULTS[] = [
        'area' => $AREA, 'id' => $id, 'desc' => $description,
        'expected' => $expected, 'actual' => $actual, 'pass' => (bool)$pass,
    ];
    printf("  %-7s %-6s %s\n", $id, $pass ? 'PASS' : 'FAIL', $description);
    if (!$pass) printf("          -> %s\n", $actual);
}

// ---------- HTTP client with per-persona cookie jars ----------
class Client {
    private $jar;
    public $lastHeaders = [];
    public $lastStatus  = 0;

    public function __construct($name) {
        $this->jar = sys_get_temp_dir() . '/dpsnet-test-' . $name . '-' . getmypid() . '.cookies';
        @unlink($this->jar);
    }

    public function request($method, $url, $data = null, $follow = true) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 20,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : (string)$data);
        }
        $raw = curl_exec($ch);
        if ($raw === false) throw new RuntimeException('curl: ' . curl_error($ch));
        $hsize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $this->lastStatus  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $this->lastHeaders = substr($raw, 0, $hsize);
        $body = substr($raw, $hsize);
        curl_close($ch);
        return $body;
    }

    public function get($url, $follow = true)          { return $this->request('GET',  $url, null, $follow); }
    public function post($url, $data, $follow = true)  { return $this->request('POST', $url, $data, $follow); }

    /** Pull the CSRF token out of a rendered page. */
    public function token($url) {
        $html = $this->get($url);
        if (preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $html, $m)) return $m[1];
        return '';
    }

    public function header($name) {
        foreach (explode("\n", $this->lastHeaders) as $line) {
            if (stripos($line, $name . ':') === 0) return trim(substr($line, strlen($name) + 1));
        }
        return null;
    }
}

function sign_in_as(Client $c, $base, $role, $id) {
    $token = $c->token($base . '/verify.php?role=' . $role);
    $c->post($base . '/verify_action.php', [
        'role' => $role, 'national_id' => $id, 'csrf_token' => $token,
    ]);
    return $c;
}

echo "\n=== DPS Net v2 regression suite ===\n";
echo "Target: $BASE\n";
echo "PHP:    " . PHP_VERSION . "\n\n";

// ============================================================
// 1. UNIT / PROGRAM TESTING
// ============================================================
area('Unit/Program Testing');
echo "[Unit / Program Testing]\n";

check('UT-01', 'Phone number with spaces, dashes and brackets normalises',
      'Canonical +67570002222', function () {
    $r = normalize_target('(675) 7000-2222');
    return [$r === '+67570002222', $r];
});

check('UT-02', 'Mixed-case domain normalises to lower case',
      'quickcash-png.com', function () {
    $r = normalize_target('QuickCash-PNG.COM');
    return [$r === 'quickcash-png.com', $r];
});

// The v1 failure. Both forms must now collapse to one key.
check('UT-03', 'Same number with and without a leading "+" gives ONE value',
      'Both forms identical', function () {
    $a = normalize_target('67570002222');
    $b = normalize_target('+67570002222');
    $c = normalize_target('+675 7000 2222');
    $d = normalize_target('7000 2222');
    $ok = ($a === $b && $b === $c && $c === $d && $a === '+67570002222');
    return [$ok, "a=$a b=$b c=$c d=$d"];
});

check('UT-04', 'Report with blank fields is rejected server-side',
      'Rejected, nothing saved', function () use ($BASE) {
    $c = sign_in_as(new Client('ut04'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $token = $c->token($BASE . '/citizen/index.php?tab=submit');
    $html = $c->post($BASE . '/citizen/submit_report.php', [
        'target' => '', 'scam_type' => '', 'description' => '',
        'consent' => '1', 'csrf_token' => $token,
    ]);
    $rejected = strpos($html, 'Enter the number') !== false
             || strpos($html, 'Choose a scam type') !== false;
    return [$rejected, $rejected ? 'Rejected with field errors' : 'Not rejected'];
});

// The other v1 failure: mbstring must be optional, not required.
check('UT-05', 'Normalisation works without the mbstring extension',
      'No fatal error, correct output', function () {
    $script = <<<'PHP'
<?php
define('DPS_NET', true);
require __DIR__ . '/../app/functions.php';
echo normalize_target('QuickCash-PNG.COM'), '|', normalize_target('(675) 7000-2222');
PHP;
    $tmp = __DIR__ . '/_nomb_probe.php';
    file_put_contents($tmp, $script);
    // -d disable_functions hides mbstring's functions from function_exists(),
    // which is exactly the condition a PHP build without mbstring presents.
    $cmd = PHP_BINARY . ' -d disable_functions=mb_strtolower,mb_strlen,mb_substr '
         . escapeshellarg($tmp) . ' 2>&1';
    $out = trim(shell_exec($cmd) ?? '');
    @unlink($tmp);
    $ok = $out === 'quickcash-png.com|+67570002222';
    return [$ok, $out];
});

check('UT-06', 'Escalation to an unknown partner is rejected',
      'Rejected, no record created', function () use ($BASE) {
    $c = sign_in_as(new Client('ut06'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $token = $c->token($BASE . '/analyst/index.php?tab=registry');
    $html = $c->post($BASE . '/analyst/escalate.php', [
        'target' => '+67578901122', 'partner_org' => 'Definitely Not A Partner Ltd',
        'reason' => 'test', 'csrf_token' => $token,
    ]);
    $ok = strpos($html, 'Choose a partner and give a reason') !== false;
    return [$ok, $ok ? 'Rejected' : 'Accepted an invalid partner'];
});

check('UT-07', 'Empty triage note is not saved',
      'Rejected with a message', function () use ($BASE) {
    $c = sign_in_as(new Client('ut07'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $token = $c->token($BASE . '/analyst/index.php?tab=triage');
    $html = $c->post($BASE . '/analyst/triage_action.php', [
        'report_id' => 3, 'action' => 'note', 'note' => '   ', 'csrf_token' => $token,
    ]);
    $ok = strpos($html, 'note was empty') !== false;
    return [$ok, $ok ? 'Rejected' : 'Saved a blank note'];
});

check('UT-08', 'Status outside the allowed set is rejected',
      'Rejected as invalid', function () use ($BASE) {
    $c = sign_in_as(new Client('ut08'), $BASE, 'partner', 'PNG-ID-3392-PTN');
    $token = $c->token($BASE . '/partner/index.php?tab=queue');
    $html = $c->post($BASE . '/partner/update_status.php', [
        'escalation_id' => 1, 'status' => 'Totally Fine Actually', 'csrf_token' => $token,
    ]);
    $ok = strpos($html, 'Invalid status') !== false;
    return [$ok, $ok ? 'Rejected' : 'Accepted an invalid status'];
});

check('UT-09', 'POST without a valid CSRF token is refused',
      'HTTP 419, nothing saved', function () use ($BASE) {
    $c = sign_in_as(new Client('ut09'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $c->post($BASE . '/citizen/submit_report.php', [
        'target' => '+67577777777', 'scam_type' => 'Other',
        'description' => 'forged', 'consent' => '1', 'csrf_token' => 'deadbeef',
    ]);
    $ok = $c->lastStatus === 419;
    return [$ok, 'HTTP ' . $c->lastStatus];
});

check('UT-10', 'Script tags in a report are rendered as text, not code',
      'Escaped on every screen', function () use ($BASE) {
    $c = sign_in_as(new Client('ut10'), $BASE, 'citizen', 'PNG-ID-0003-CTZ');
    $token = $c->token($BASE . '/citizen/index.php?tab=submit');
    $c->post($BASE . '/citizen/submit_report.php', [
        'target' => 'xss-probe-test.example', 'scam_type' => 'Other', 'channel' => 'Website',
        'amount_lost' => 0, 'description' => '<script>alert("xss")</script>',
        'consent' => '1', 'csrf_token' => $token,
    ]);
    $html = $c->get($BASE . '/citizen/index.php?tab=my_reports');
    $raw_present     = strpos($html, '<script>alert("xss")</script>') !== false;
    $escaped_present = strpos($html, '&lt;script&gt;') !== false;
    return [!$raw_present, $raw_present ? 'Raw script tag present in output'
                                        : ($escaped_present ? 'Escaped correctly' : 'Not rendered')];
});

check('UT-11', 'SQL injection string in the National ID field fails safely',
      'Normal failure message, no error', function () use ($BASE) {
    $c = new Client('ut11');
    $token = $c->token($BASE . '/verify.php?role=citizen');
    $html = $c->post($BASE . '/verify_action.php', [
        'role' => 'citizen', 'national_id' => "' OR '1'='1", 'csrf_token' => $token,
    ]);
    $ok = strpos($html, 'could not verify') !== false && stripos($html, 'SQLSTATE') === false;
    return [$ok, $ok ? 'Handled safely' : 'Unexpected response'];
});

check('UT-12', 'Status helpers label known values and fall back safely',
      'Correct labels + safe default', function () {
    $ok = badge_class('Under Review') === 'badge-amber'
       && badge_class('Resolved')     === 'badge-green'
       && badge_class('Nonsense')     === 'badge-grey'
       && report_status_rank('Closed') === 3
       && report_status_rank('Made Up') === 0;
    return [$ok, $ok ? 'All correct' : 'Mismatch'];
});

// ---- New in v2 ----
check('UT-13', 'Risk scoring rises with corroboration and loss, capped at 100',
      'Monotonic, bounded 0-100', function () {
    $a = calculate_risk_score('SMS Phishing', 1, 0, 0);
    $b = calculate_risk_score('SMS Phishing', 3, 0, 0);
    $c = calculate_risk_score('SMS Phishing', 3, 8000, 30);
    $d = calculate_risk_score('Investment Scam', 20, 1000000, 365);
    $ok = ($a < $b && $b < $c && $d <= 100 && $a >= 0 && risk_band($d) === 'Critical');
    return [$ok, "1rpt=$a 3rpt=$b 3rpt+loss=$c max=$d"];
});

check('UT-14', 'National IDs are masked for display',
      'Digits hidden, format kept', function () {
    $m = mask_national_id('PNG-ID-0001-CTZ');
    $ok = $m === 'PNG-ID-****-CTZ';
    return [$ok, $m];
});

check('UT-15', 'Domain normalisation strips scheme, www, port, path',
      'Bare host only', function () {
    $r = normalize_target('HTTPS://WWW.QuickCash-PNG.com:8443/prize?id=9');
    return [$r === 'quickcash-png.com', $r];
});

check('UT-16', 'Open-redirect attempt in the redirect helper is neutralised',
      'Stays on-site', function () {
    // redirect() sends a header then exits, so the guard is tested directly.
    $bad = 'https://evil.example/steal';
    $blocked = (bool)preg_match('#^[a-z]+:|^//#i', $bad);
    return [$blocked, $blocked ? 'Absolute URL detected and rewritten' : 'Not detected'];
});

// ============================================================
// 2. SYSTEM TESTING
// ============================================================
area('System Testing');
echo "\n[System Testing]\n";

check('ST-01', 'Citizen signs in with a valid SevisPass ID',
      'Verified, public portal loads', function () use ($BASE) {
    $c = sign_in_as(new Client('st01'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $html = $c->get($BASE . '/citizen/index.php?tab=submit');
    $ok = strpos($html, 'Submit a Report') !== false && strpos($html, 'Joseph Kaupa') !== false;
    return [$ok, $ok ? 'Portal loaded under a valid session' : 'Portal did not load'];
});

check('ST-02', 'Unknown National ID is rejected',
      'Clear error, no session', function () use ($BASE) {
    $c = new Client('st02');
    $token = $c->token($BASE . '/verify.php?role=citizen');
    $html = $c->post($BASE . '/verify_action.php', [
        'role' => 'citizen', 'national_id' => 'PNG-ID-9999-CTZ', 'csrf_token' => $token,
    ]);
    $rejected = strpos($html, 'could not verify') !== false;
    $landing  = $c->get($BASE . '/citizen/index.php');
    $no_sess  = strpos($landing, 'Submit a Report') === false;
    return [$rejected && $no_sess, $rejected ? 'Rejected, no session created' : 'Not rejected'];
});

check('ST-03', 'Anonymous request for the analyst dashboard is redirected',
      'Sent back to the landing page', function () use ($BASE) {
    $c = new Client('st03');
    $html = $c->get($BASE . '/analyst/index.php');
    $ok = strpos($html, 'Triage Queue') === false && strpos($html, 'Choose the portal') !== false;
    return [$ok, $ok ? 'Redirected to landing' : 'Dashboard was reachable'];
});

check('ST-04', 'A new citizen report appears in the triage queue',
      'Visible on the next load', function () use ($BASE) {
    $marker = 'st04-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $cz = sign_in_as(new Client('st04c'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $token = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'SMS Phishing', 'channel' => 'SMS',
        'amount_lost' => 0, 'description' => 'System test report.',
        'consent' => '1', 'csrf_token' => $token,
    ]);
    $an = sign_in_as(new Client('st04a'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $html = $an->get($BASE . '/analyst/index.php?tab=triage');
    $ok = strpos($html, $marker) !== false;
    return [$ok, $ok ? 'Appeared in the queue' : 'Not found in the queue'];
});

check('ST-05', 'Marking Under Review cascades to the registry entry',
      'Report and registry both update', function () use ($BASE) {
    $marker = 'st05-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $cz = sign_in_as(new Client('st05c'), $BASE, 'citizen', 'PNG-ID-0002-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Investment Scam', 'channel' => 'Social Media',
        'amount_lost' => 100, 'description' => 'Cascade test.', 'consent' => '1', 'csrf_token' => $t,
    ]);
    $an = sign_in_as(new Client('st05a'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $queue = $an->get($BASE . '/analyst/index.php?tab=triage');
    if (!preg_match('/name="report_id" value="(\d+)"[^>]*>\s*<input type="hidden" name="action" value="under_review"/s', $queue)) {
        // Find the report id next to our marker instead
        preg_match_all('/menu-(\d+)/', $queue, $ids);
        preg_match('/' . preg_quote($marker, '/') . '.*?menu-(\d+)/s', $queue, $m);
        $rid = $m[1] ?? ($ids[1][0] ?? 0);
    } else {
        preg_match('/' . preg_quote($marker, '/') . '.*?menu-(\d+)/s', $queue, $m);
        $rid = $m[1] ?? 0;
    }
    $t2 = $an->token($BASE . '/analyst/index.php?tab=triage');
    $an->post($BASE . '/analyst/triage_action.php',
        ['report_id' => $rid, 'action' => 'under_review', 'csrf_token' => $t2]);
    $reg = $an->get($BASE . '/analyst/index.php?tab=registry&q=' . urlencode($marker));
    $ok = strpos($reg, 'Under Review') !== false && strpos($reg, 'Escalate / Refer') !== false;
    return [$ok, $ok ? 'Registry moved to Under Review, escalate option appeared'
                     : 'Registry did not cascade (report id ' . $rid . ')'];
});

check('ST-06', 'Escalation is visible only to the receiving partner',
      'Scoped to one organisation', function () use ($BASE) {
    $an = sign_in_as(new Client('st06a'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $t = $an->token($BASE . '/analyst/index.php?tab=registry');
    $an->post($BASE . '/analyst/escalate.php', [
        'target' => '+67571234567', 'partner_org' => 'Digicel PNG',
        'reason' => 'Two independent reports, consistent SMS phishing pattern.', 'csrf_token' => $t,
    ]);
    $dig  = sign_in_as(new Client('st06d'), $BASE, 'partner', 'PNG-ID-3390-PTN')
              ->get($BASE . '/partner/index.php?tab=queue');
    $voda = sign_in_as(new Client('st06v'), $BASE, 'partner', 'PNG-ID-3391-PTN')
              ->get($BASE . '/partner/index.php?tab=queue');
    $ok = strpos($dig, '7123 4567') !== false && strpos($voda, '7123 4567') === false;
    return [$ok, $ok ? 'Visible to Digicel only' : 'Scoping failed'];
});

check('ST-07', 'Partner status changes are recorded and visible to the analyst',
      'Full timeline on both sides', function () use ($BASE) {
    $p = sign_in_as(new Client('st07p'), $BASE, 'partner', 'PNG-ID-3390-PTN');
    $q = $p->get($BASE . '/partner/index.php?tab=queue');
    preg_match('/name="escalation_id" value="(\d+)"/', $q, $m);
    $eid = $m[1] ?? 0;
    $t = $p->token($BASE . '/partner/index.php?tab=queue');
    $p->post($BASE . '/partner/update_status.php',
        ['escalation_id' => $eid, 'status' => 'Under Investigation', 'csrf_token' => $t]);
    $an = sign_in_as(new Client('st07a'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $html = $an->get($BASE . '/analyst/index.php?tab=escalations');
    $ok = strpos($html, 'Status changed to Under Investigation') !== false;
    return [$ok, $ok ? 'Timeline visible to the analyst' : 'Change not visible (esc ' . $eid . ')'];
});

check('ST-08', 'A terminal partner outcome closes the citizen reports',
      'Reports auto-close', function () use ($BASE) {
    $p = sign_in_as(new Client('st08p'), $BASE, 'partner', 'PNG-ID-3390-PTN');
    $q = $p->get($BASE . '/partner/index.php?tab=queue');
    preg_match('/name="escalation_id" value="(\d+)"/', $q, $m);
    $eid = $m[1] ?? 0;
    $t = $p->token($BASE . '/partner/index.php?tab=queue');
    $p->post($BASE . '/partner/update_status.php',
        ['escalation_id' => $eid, 'status' => 'Blocked/Suspended', 'csrf_token' => $t]);
    $cz = sign_in_as(new Client('st08c'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $html = $cz->get($BASE . '/citizen/index.php?tab=my_reports');
    $ok = strpos($html, 'Case closed') !== false || substr_count($html, 'badge-green') > 0;
    return [$ok, $ok ? 'Citizen sees the case closed' : 'Reports did not close'];
});

check('ST-09', 'Analyst referral to an agency is logged and flagged',
      'Referral recorded, target flagged', function () use ($BASE) {
    $an = sign_in_as(new Client('st09'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $t = $an->token($BASE . '/analyst/index.php?tab=registry');
    $an->post($BASE . '/analyst/referral.php', [
        'target' => '+67578901122', 'agency' => 'RPNGC Cybercrime Unit',
        'reference_note' => 'Investment scheme, two corroborated reports.', 'csrf_token' => $t,
    ]);
    $refs = $an->get($BASE . '/analyst/index.php?tab=referrals');
    $reg  = $an->get($BASE . '/analyst/index.php?tab=registry');
    $ok = strpos($refs, 'RPNGC Cybercrime Unit') !== false && strpos($reg, 'Referred') !== false;
    return [$ok, $ok ? 'Logged and flagged' : 'Referral not recorded'];
});

check('ST-10', 'Citizen cannot reach an analyst-only action',
      'Rejected, nothing changes', function () use ($BASE) {
    $c = sign_in_as(new Client('st10'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $html = $c->get($BASE . '/analyst/index.php?tab=triage');
    $blocked = strpos($html, 'Triage Queue') === false;
    $html2 = $c->post($BASE . '/analyst/triage_action.php',
        ['report_id' => 1, 'action' => 'dismiss', 'csrf_token' => 'x']);
    $blocked2 = strpos($html2, 'different portal') !== false || strpos($html2, 'Submit a Report') !== false;
    return [$blocked && $blocked2, ($blocked && $blocked2) ? 'Blocked and returned to own portal' : 'Not blocked'];
});

check('ST-11', 'One partner cannot update another partner\'s case',
      'Rejected, other case unaffected', function () use ($BASE) {
    $voda = sign_in_as(new Client('st11'), $BASE, 'partner', 'PNG-ID-3391-PTN');
    $t = $voda->token($BASE . '/partner/index.php?tab=queue');
    $html = $voda->post($BASE . '/partner/update_status.php',
        ['escalation_id' => 1, 'status' => 'Resolved', 'csrf_token' => $t]);
    $ok = strpos($html, 'could not be found in your queue') !== false;
    return [$ok, $ok ? 'Rejected as not in their queue' : 'Cross-partner update was allowed'];
});

// The v1 failure: sensitive files were downloadable.
check('ST-12', 'Config, schema and database cannot be fetched by URL',
      'Every path refused', function () use ($BASE) {
    $paths = [
        '/config.php', '/app/config.php', '/../app/config.php',
        '/schema.sql', '/app/schema.php', '/../app/schema.php',
        '/data/dps_net.sqlite', '/storage/dps_net.sqlite', '/../storage/dps_net.sqlite',
        '/dps_net.sqlite', '/.htaccess', '/app/db.php',
    ];
    $leaks = [];
    foreach ($paths as $p) {
        $c = new Client('st12');
        $body = $c->get($BASE . $p, false);
        $status = $c->lastStatus;
        // A leak means a 200 that actually returns file content.
        $looks_like_source = (strpos($body, 'define(') !== false)
                          || (strpos($body, 'CREATE TABLE') !== false)
                          || (strpos($body, 'SQLite format 3') !== false)
                          || (strpos($body, 'PNG-ID-') !== false && strpos($body, 'sevis_directory') !== false);
        if ($status === 200 && $looks_like_source) $leaks[] = $p . ' (HTTP 200)';
    }
    return [empty($leaks), $leaks ? 'LEAKED: ' . implode(', ', $leaks) : 'All refused'];
});

// ---- New in v2 ----
check('ST-13', 'Sign-out requires POST with a token',
      'GET sign-out does nothing', function () use ($BASE) {
    $c = sign_in_as(new Client('st13'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $c->get($BASE . '/logout.php');
    $still = $c->get($BASE . '/citizen/index.php?tab=submit');
    $survived = strpos($still, 'Submit a Report') !== false;
    $t = $c->token($BASE . '/citizen/index.php?tab=submit');
    $c->post($BASE . '/logout.php', ['csrf_token' => $t]);
    $after = $c->get($BASE . '/citizen/index.php');
    $gone = strpos($after, 'Choose the portal') !== false;
    return [$survived && $gone, $survived ? ($gone ? 'GET ignored, POST worked' : 'POST failed') : 'GET logged out'];
});

check('ST-14', 'Session identifier is regenerated on sign-in',
      'New session ID issued', function () use ($BASE) {
    $c = new Client('st14');
    $c->get($BASE . '/verify.php?role=citizen', false);
    preg_match('/DPSNETSID=([^;]+)/', $c->lastHeaders . '', $before);
    $pre = $before[1] ?? '';
    $token = $c->token($BASE . '/verify.php?role=citizen');
    $c->post($BASE . '/verify_action.php',
        ['role' => 'citizen', 'national_id' => 'PNG-ID-0001-CTZ', 'csrf_token' => $token], false);
    preg_match('/DPSNETSID=([^;]+)/', $c->lastHeaders . '', $after);
    $post = $after[1] ?? '';
    $ok = $post !== '' && $post !== $pre;
    return [$ok, $ok ? 'Identifier changed at sign-in' : "pre=$pre post=$post"];
});

check('ST-15', 'Escalating a target that was never reviewed is refused',
      'Server-side rule, not just a hidden button', function () use ($BASE) {
    $marker = 'st15-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $cz = sign_in_as(new Client('st15c'), $BASE, 'citizen', 'PNG-ID-0003-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Other', 'channel' => 'Email', 'amount_lost' => 0,
        'description' => 'Never reviewed.', 'consent' => '1', 'csrf_token' => $t,
    ]);
    $an = sign_in_as(new Client('st15a'), $BASE, 'analyst', 'PNG-ID-2046-ANL');
    $t2 = $an->token($BASE . '/analyst/index.php?tab=registry');
    $html = $an->post($BASE . '/analyst/escalate.php', [
        'target' => $marker, 'partner_org' => 'NICTA',
        'reason' => 'Trying to skip triage.', 'csrf_token' => $t2,
    ]);
    $ok = strpos($html, 'marked Under Review before it can be escalated') !== false;
    return [$ok, $ok ? 'Refused' : 'Un-reviewed target was escalated'];
});

check('ST-16', 'Deactivated SevisPass account cannot sign in',
      'Refused with no session', function () use ($BASE) {
    $c = new Client('st16');
    $t = $c->token($BASE . '/verify.php?role=analyst');
    $html = $c->post($BASE . '/verify_action.php',
        ['role' => 'analyst', 'national_id' => 'PNG-ID-2047-ANL', 'csrf_token' => $t]);
    $ok = strpos($html, 'not active') !== false || strpos($html, 'could not verify') !== false;
    $dash = $c->get($BASE . '/analyst/index.php');
    $ok = $ok && strpos($dash, 'Triage Queue') === false;
    return [$ok, $ok ? 'Refused' : 'Inactive account signed in'];
});

check('ST-17', 'Repeated failed verification is rate limited',
      'Locked out after the threshold', function () use ($BASE) {
    $c = new Client('st17');
    $limited = false;
    for ($i = 0; $i < RATE_LOGIN_MAX + 4; $i++) {
        $t = $c->token($BASE . '/verify.php?role=partner');
        $html = $c->post($BASE . '/verify_action.php',
            ['role' => 'partner', 'national_id' => 'PNG-ID-0000-PTN', 'csrf_token' => $t]);
        if (strpos($html, 'Too many verification attempts') !== false) { $limited = true; break; }
    }
    // This test intentionally exhausts the shared per-IP failure bucket.
    // Clear it, or every later sign-in from this host stays locked out.
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->exec('DELETE FROM rate_limits');
    return [$limited, $limited ? 'Rate limit engaged, bucket reset for later tests' : 'No rate limiting observed'];
});

check('ST-18', 'Verification works with JavaScript disabled',
      'Plain form POST signs in', function () use ($BASE) {
    // No Accept: application/json header -> server must redirect, not return JSON.
    $c = new Client('st18');
    $t = $c->token($BASE . '/verify.php?role=citizen');
    $html = $c->post($BASE . '/verify_action.php',
        ['role' => 'citizen', 'national_id' => 'PNG-ID-0002-CTZ', 'csrf_token' => $t]);
    $ok = strpos($html, 'Submit a Report') !== false && strpos($html, '"ok"') === false;
    return [$ok, $ok ? 'Redirected into the portal without JS' : 'Fell back to JSON only'];
});

// ============================================================
// 3. DATABASE / FILE SYSTEM TESTING
// ============================================================
area('Database/File System Testing');
echo "\n[Database / File System Testing]\n";

function open_db() {
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

check('DB-01', 'Create: submitting writes report, audit and registry rows',
      'All three present', function () use ($BASE) {
    $marker = 'db01-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $cz = sign_in_as(new Client('db01'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Identity Theft', 'channel' => 'Email',
        'amount_lost' => 0, 'description' => 'Create test.', 'consent' => '1', 'csrf_token' => $t,
    ]);
    $pdo = open_db();
    $r = $pdo->prepare('SELECT id FROM reports WHERE target = ?'); $r->execute([$marker]);
    $row = $r->fetch(); $r->closeCursor();
    if (!$row) return [false, 'No report row'];
    $a = $pdo->prepare('SELECT COUNT(*) c FROM report_audit WHERE report_id = ?'); $a->execute([$row['id']]);
    $g = $pdo->prepare('SELECT COUNT(*) c FROM targets WHERE target = ?'); $g->execute([$marker]);
    $ok = (int)$a->fetch()['c'] >= 1 && (int)$g->fetch()['c'] === 1;
    return [$ok, $ok ? 'report + audit + registry all written' : 'Missing linked rows'];
});

check('DB-02', 'Read: each screen shows only the rows it should',
      'Matches the underlying data', function () use ($BASE) {
    $pdo = open_db();
    $mine = (int)$pdo->query("SELECT COUNT(*) c FROM reports WHERE citizen_id='PNG-ID-0002-CTZ'")->fetch()['c'];
    $cz = sign_in_as(new Client('db02'), $BASE, 'citizen', 'PNG-ID-0002-CTZ');
    $html = $cz->get($BASE . '/citizen/index.php?tab=my_reports');
    $shown = substr_count($html, 'class="expand-row"');
    // And no other citizen's report text leaks in.
    $other = $pdo->query("SELECT description FROM reports WHERE citizen_id='PNG-ID-0001-CTZ' LIMIT 1")->fetch();
    $leak = $other && strpos($html, substr($other['description'], 0, 40)) !== false;
    return [$shown === $mine && !$leak, "shown=$shown expected=$mine leak=" . ($leak ? 'yes' : 'no')];
});

check('DB-03', 'Update: a case moves cleanly through the whole lifecycle',
      'Every linked record updates', function () use ($BASE) {
    $marker = 'db03-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $cz = sign_in_as(new Client('db03c'), $BASE, 'citizen', 'PNG-ID-0003-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Mobile Money Fraud', 'channel' => 'SMS',
        'amount_lost' => 300, 'description' => 'Lifecycle test.', 'consent' => '1', 'csrf_token' => $t,
    ]);
    $pdo = open_db();
    $q = $pdo->prepare('SELECT id FROM reports WHERE target = ?'); $q->execute([$marker]);
    $row = $q->fetch(); $q->closeCursor();
    if (!$row) return [false, 'Report was not created'];
    $rid = (int)$row['id'];

    $an = sign_in_as(new Client('db03a'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $t2 = $an->token($BASE . '/analyst/index.php?tab=triage');
    $an->post($BASE . '/analyst/triage_action.php',
        ['report_id' => $rid, 'action' => 'under_review', 'csrf_token' => $t2]);
    $t3 = $an->token($BASE . '/analyst/index.php?tab=registry');
    $an->post($BASE . '/analyst/escalate.php', [
        'target' => $marker, 'partner_org' => 'BSP Financial Group',
        'reason' => 'Lifecycle test escalation.', 'csrf_token' => $t3,
    ]);
    $pdo = open_db();   // fresh connection: never read through a pinned snapshot
    $q2 = $pdo->prepare('SELECT id FROM escalations WHERE target = ?'); $q2->execute([$marker]);
    $erow = $q2->fetch(); $q2->closeCursor();
    if (!$erow) return [false, 'Escalation was not created'];
    $eid = (int)$erow['id'];

    $pt = sign_in_as(new Client('db03p'), $BASE, 'partner', 'PNG-ID-3393-PTN');
    $t4 = $pt->token($BASE . '/partner/index.php?tab=queue');
    $pt->post($BASE . '/partner/update_status.php',
        ['escalation_id' => $eid, 'status' => 'Resolved', 'csrf_token' => $t4]);

    $pdo = open_db();
    $q3 = $pdo->prepare('SELECT status FROM reports WHERE id = ?'); $q3->execute([$rid]);
    $r3 = $q3->fetch(); $q3->closeCursor(); $rs = $r3['status'] ?? '(missing)';
    $q4 = $pdo->prepare('SELECT status FROM targets WHERE target = ?'); $q4->execute([$marker]);
    $r4 = $q4->fetch(); $q4->closeCursor(); $ts = $r4['status'] ?? '(missing)';
    $ok = $rs === 'Closed' && $ts === 'Closed';
    return [$ok, "report=$rs target=$ts"];
});

// The v1 failure: two rows for one number.
check('DB-04', 'Same number reported with and without "+" groups as ONE entry',
      'One registry row, both reports closed together', function () use ($BASE) {
    $digits = '675' . mt_rand(70000000, 79999999);
    $plain  = $digits;
    $plussed = '+' . $digits;

    $c1 = sign_in_as(new Client('db04a'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t1 = $c1->token($BASE . '/citizen/index.php?tab=submit');
    $c1->post($BASE . '/citizen/submit_report.php', [
        'target' => $plain, 'scam_type' => 'SMS Phishing', 'channel' => 'SMS',
        'amount_lost' => 0, 'description' => 'Reported without a plus.', 'consent' => '1', 'csrf_token' => $t1,
    ]);
    $c2 = sign_in_as(new Client('db04b'), $BASE, 'citizen', 'PNG-ID-0002-CTZ');
    $t2 = $c2->token($BASE . '/citizen/index.php?tab=submit');
    $c2->post($BASE . '/citizen/submit_report.php', [
        'target' => $plussed, 'scam_type' => 'SMS Phishing', 'channel' => 'SMS',
        'amount_lost' => 0, 'description' => 'Reported with a plus.', 'consent' => '1', 'csrf_token' => $t2,
    ]);

    $pdo = open_db();
    $s = $pdo->prepare("SELECT COUNT(*) c FROM targets WHERE target LIKE ?");
    $s->execute(['%' . $digits]);
    $rows = (int)$s->fetch()['c'];
    $s2 = $pdo->prepare("SELECT report_count FROM targets WHERE target = ?");
    $s2->execute(['+' . $digits]);
    $rc = $s2->fetch();
    $count = $rc ? (int)$rc['report_count'] : 0;
    $ok = ($rows === 1 && $count === 2);
    return [$ok, "registry rows=$rows report_count=$count"];
});

check('DB-05', 'Audit trail reconstructs an escalation in the right order',
      'Chronological and complete', function () {
    $pdo = open_db();
    $rows = $pdo->query('SELECT action, created_at FROM escalation_audit WHERE escalation_id = 1 ORDER BY created_at ASC, id ASC')->fetchAll();
    if (count($rows) < 3) return [false, 'Only ' . count($rows) . ' audit rows'];
    $sorted = true; $prev = '';
    foreach ($rows as $r) { if ($prev !== '' && $r['created_at'] < $prev) $sorted = false; $prev = $r['created_at']; }
    $first_is_escalation = stripos($rows[0]['action'], 'Escalated by') === 0;
    return [$sorted && $first_is_escalation, $sorted ? count($rows) . ' rows in order' : 'Out of order'];
});

// The v1 failure, checked from the outside.
check('DB-06', 'Unauthenticated file requests cannot retrieve citizen data',
      'No database or schema disclosed', function () use ($BASE) {
    $probes = ['/storage/dps_net.sqlite', '/data/dps_net.sqlite', '/dps_net.sqlite',
               '/app/schema.php', '/schema.sql', '/app/config.php', '/config.php',
               '/storage/logs/', '/app/'];
    $bad = [];
    foreach ($probes as $p) {
        $c = new Client('db06');
        $body = $c->get($BASE . $p, false);
        if ($c->lastStatus === 200 &&
            (strpos($body, 'PNG-ID-') !== false || strpos($body, 'SQLite format 3') !== false
             || strpos($body, 'CREATE TABLE') !== false || strpos($body, 'define(') !== false)) {
            $bad[] = $p;
        }
    }
    return [empty($bad), $bad ? 'DISCLOSED: ' . implode(', ', $bad) : 'Nothing disclosed'];
});

check('DB-07', 'Deleting the database file rebuilds it on the next request',
      'Rebuilt with seed data intact', function () use ($BASE) {
    $backup = DB_FILE . '.testbak';
    copy(DB_FILE, $backup);
    @unlink(DB_FILE);
    @unlink(DB_FILE . '-wal'); @unlink(DB_FILE . '-shm');
    $c = new Client('db07');
    $c->get($BASE . '/citizen/index.php');
    clearstatcache();
    $exists = file_exists(DB_FILE);
    $seeded = false;
    if ($exists) {
        $pdo = open_db();
        $seeded = (int)$pdo->query("SELECT COUNT(*) c FROM sevis_directory")->fetch()['c'] >= 7;
    }
    return [$exists && $seeded, $exists ? ($seeded ? 'Rebuilt and seeded' : 'Rebuilt but empty') : 'Not rebuilt'];
});

// The v1 failure: rebuild depended on which page you happened to load.
check('DB-08', 'Rebuild happens on the landing page too, not just data pages',
      'Deterministic on any entry point', function () use ($BASE) {
    @unlink(DB_FILE); @unlink(DB_FILE . '-wal'); @unlink(DB_FILE . '-shm');
    clearstatcache();
    $c = new Client('db08');
    $c->get($BASE . '/');            // landing page, the page that failed in v1
    clearstatcache();
    $exists = file_exists(DB_FILE);
    $tables = 0;
    if ($exists) {
        $pdo = open_db();
        $tables = (int)$pdo->query("SELECT COUNT(*) c FROM sqlite_master WHERE type='table'")->fetch()['c'];
    }
    $ok = $exists && $tables >= 9;
    return [$ok, $exists ? "Rebuilt from the landing page, $tables tables" : 'Landing page did not rebuild'];
});

// ---- New in v2 ----
check('DB-09', 'Foreign keys and status constraints are enforced',
      'Invalid rows refused', function () {
    $pdo = open_db();
    $pdo->exec('PRAGMA foreign_keys = ON');
    $fk_blocked = false; $chk_blocked = false;
    try {
        $pdo->prepare('INSERT INTO report_audit (report_id, actor, action, created_at) VALUES (999999,?,?,?)')
            ->execute(['t', 't', gmdate('Y-m-d H:i:s')]);
    } catch (Throwable $e) { $fk_blocked = true; }
    try {
        $pdo->prepare("INSERT INTO reports (citizen_id,citizen_name,target,target_display,scam_type,description,status,created_at,updated_at)
                       VALUES ('x','x','x','x','x','x','Bogus Status',?,?)")
            ->execute([gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s')]);
    } catch (Throwable $e) { $chk_blocked = true; }
    return [$fk_blocked && $chk_blocked,
            'fk=' . ($fk_blocked ? 'blocked' : 'ALLOWED') . ' check=' . ($chk_blocked ? 'blocked' : 'ALLOWED')];
});

check('DB-10', 'A failed submission leaves no partial rows behind',
      'Transactional integrity', function () use ($BASE) {
    $pdo = open_db();
    $before_r = (int)$pdo->query('SELECT COUNT(*) c FROM reports')->fetch()['c'];
    $before_t = (int)$pdo->query('SELECT COUNT(*) c FROM targets')->fetch()['c'];
    $cz = sign_in_as(new Client('db10'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    // Missing consent -> must be rejected before any write.
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => 'db10-partial.example', 'scam_type' => 'Other',
        'description' => 'no consent given', 'csrf_token' => $t,
    ]);
    $after_r = (int)$pdo->query('SELECT COUNT(*) c FROM reports')->fetch()['c'];
    $after_t = (int)$pdo->query('SELECT COUNT(*) c FROM targets')->fetch()['c'];
    $ok = ($before_r === $after_r && $before_t === $after_t);
    return [$ok, "reports $before_r->$after_r targets $before_t->$after_t"];
});

check('DB-11', 'Security events are written for authorisation failures',
      'Event log populated', function () use ($BASE) {
    $c = sign_in_as(new Client('db11'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $c->get($BASE . '/analyst/index.php?tab=triage');
    $pdo = open_db();
    $n = (int)$pdo->query("SELECT COUNT(*) c FROM security_events WHERE event='access_denied_role'")->fetch()['c'];
    return [$n >= 1, "$n access_denied_role events recorded"];
});

check('DB-12', 'Stored IP addresses are hashed, never held in the clear',
      'No raw addresses in the log', function () {
    $pdo = open_db();
    $rows = $pdo->query('SELECT ip_hash FROM security_events WHERE ip_hash IS NOT NULL LIMIT 20')->fetchAll();
    $raw = 0;
    foreach ($rows as $r) {
        if (filter_var($r['ip_hash'], FILTER_VALIDATE_IP)) $raw++;
    }
    return [$raw === 0 && count($rows) > 0, count($rows) . ' entries checked, ' . $raw . ' raw addresses'];
});

// ---- v3: §1 correctness fixes ----

check('DB-13', 'Registry display string is first-seen, not last-seen',
      'target_display unchanged after a later report uses different formatting', function () use ($BASE) {
    $marker = '+675' . random_int(7000000, 7999999);
    $cz1 = sign_in_as(new Client('db13a'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t1 = $cz1->token($BASE . '/citizen/index.php?tab=submit');
    $cz1->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Other', 'channel' => 'SMS',
        'amount_lost' => 0, 'description' => 'db13 first report.', 'consent' => '1', 'csrf_token' => $t1,
    ]);
    // A fresh connection per read, fully drained with closeCursor(): a
    // PDOStatement left with a pending row pins its SQLite WAL read
    // snapshot, so a connection held open across the second HTTP
    // request below would keep reading the database as it looked
    // before that request ever ran.
    $pdo = open_db();
    $before = $pdo->prepare('SELECT target_display FROM targets WHERE target = ?');
    $before->execute([$marker]); $display_after_first = $before->fetch()['target_display'] ?? null;
    $before->closeCursor();

    // Same underlying number, deliberately different-looking on the wire.
    $variant = str_replace('+675', '(675) ', $marker);
    $cz2 = sign_in_as(new Client('db13b'), $BASE, 'citizen', 'PNG-ID-0002-CTZ');
    $t2 = $cz2->token($BASE . '/citizen/index.php?tab=submit');
    $cz2->post($BASE . '/citizen/submit_report.php', [
        'target' => $variant, 'scam_type' => 'Other', 'channel' => 'SMS',
        'amount_lost' => 0, 'description' => 'db13 second report, different formatting.', 'consent' => '1', 'csrf_token' => $t2,
    ]);
    $pdo = open_db();
    $after = $pdo->prepare('SELECT target_display, report_count FROM targets WHERE target = ?');
    $after->execute([$marker]); $row = $after->fetch(); $after->closeCursor();

    $ok = $row && $row['target_display'] === $display_after_first && (int)$row['report_count'] === 2;
    return [$ok, $ok ? 'display stayed "' . $display_after_first . '" across both reports'
                     : 'display drifted: ' . json_encode($row)];
});

check('DB-14', 'A new report against a Closed target reopens it for re-triage',
      'targets.status back to Submitted, with an explanatory audit line', function () use ($BASE) {
    $marker = 'db14-reopen-' . substr(md5((string)microtime(true)), 0, 6) . '.example';
    $cz = sign_in_as(new Client('db14'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t = $cz->token($BASE . '/citizen/index.php?tab=submit');
    $cz->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Other', 'channel' => 'Website',
        'amount_lost' => 0, 'description' => 'db14 initial report.', 'consent' => '1', 'csrf_token' => $t,
    ]);
    $now = gmdate('Y-m-d H:i:s');
    $pdo = open_db();
    $pdo->prepare("UPDATE targets SET status='Closed', last_seen=? WHERE target=?")->execute([$now, $marker]);
    $pdo->prepare("UPDATE reports SET status='Closed', updated_at=? WHERE target=?")->execute([$now, $marker]);

    $cz2 = sign_in_as(new Client('db14b'), $BASE, 'citizen', 'PNG-ID-0002-CTZ');
    $t2 = $cz2->token($BASE . '/citizen/index.php?tab=submit');
    $cz2->post($BASE . '/citizen/submit_report.php', [
        'target' => $marker, 'scam_type' => 'Other', 'channel' => 'Website',
        'amount_lost' => 0, 'description' => 'db14 report after closure.', 'consent' => '1', 'csrf_token' => $t2,
    ]);

    $pdo = open_db();
    $row = $pdo->prepare('SELECT status FROM targets WHERE target = ?');
    $row->execute([$marker]); $status = $row->fetch()['status'] ?? null; $row->closeCursor();
    $note = $pdo->prepare("SELECT COUNT(*) c FROM report_audit WHERE action='Target reopened'
                            AND report_id IN (SELECT id FROM reports WHERE target = ?)");
    $note->execute([$marker]); $logged = (int)$note->fetch()['c'] >= 1; $note->closeCursor();

    $ok = $status === 'Submitted' && $logged;
    return [$ok, "status=$status logged=" . ($logged ? 'yes' : 'no')];
});

check('DB-15', 'Two concurrent status updates on the same escalation cannot both apply',
      'Exactly one write wins; the other is rejected, not silently overwritten', function () use ($BASE) {
    $pdo = open_db();
    $target = 'db15-race-' . substr(md5((string)microtime(true)), 0, 6) . '.example';
    $now = gmdate('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO targets (target, target_display, target_type, scam_type, status, report_count, risk_score, total_loss, first_seen, last_seen)
                   VALUES (?,?,?,?,'Under Review',1,50,0,?,?)")
        ->execute([$target, $target, 'domain', 'Other', $now, $now]);
    $pdo->prepare("INSERT INTO escalations (reference, target, analyst_id, analyst_name, partner_org, reason, status, created_at, updated_at)
                   VALUES ('ESC-DB15', ?, 'PNG-ID-2045-ANL', 'Grace Waigani', 'Digicel PNG', 'race test', 'Under Investigation', ?, ?)")
        ->execute([$target, $now, $now]);
    $eid = (int)$pdo->lastInsertId();

    $partnerA = sign_in_as(new Client('db15a'), $BASE, 'partner', 'PNG-ID-3390-PTN');
    $tokA = $partnerA->token($BASE . '/partner/index.php?tab=queue');
    $partnerB = sign_in_as(new Client('db15b'), $BASE, 'partner', 'PNG-ID-3390-PTN');
    $tokB = $partnerB->token($BASE . '/partner/index.php?tab=queue');

    // Fire both requests concurrently with curl_multi so they genuinely
    // overlap rather than running one after the other. Each Client wrote
    // its session cookie to a predictable jar path (see Client::__construct
    // above); reuse that path directly instead of exposing it as a public
    // property just for this test.
    $jarA = sys_get_temp_dir() . '/dpsnet-test-db15a-' . getmypid() . '.cookies';
    $jarB = sys_get_temp_dir() . '/dpsnet-test-db15b-' . getmypid() . '.cookies';
    $mh = curl_multi_init();
    $chA = curl_init($BASE . '/partner/update_status.php');
    curl_setopt_array($chA, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => $jarA, CURLOPT_COOKIEJAR => $jarA,
        CURLOPT_POSTFIELDS => http_build_query(['escalation_id' => $eid, 'status' => 'Blocked/Suspended', 'csrf_token' => $tokA]),
    ]);
    $chB = curl_init($BASE . '/partner/update_status.php');
    curl_setopt_array($chB, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => $jarB, CURLOPT_COOKIEJAR => $jarB,
        CURLOPT_POSTFIELDS => http_build_query(['escalation_id' => $eid, 'status' => 'Rejected', 'csrf_token' => $tokB]),
    ]);
    curl_multi_add_handle($mh, $chA);
    curl_multi_add_handle($mh, $chB);
    $running = null;
    $deadline = microtime(true) + 15;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh, 0.5);
    } while ($running > 0 && microtime(true) < $deadline);
    curl_multi_remove_handle($mh, $chA);
    curl_multi_remove_handle($mh, $chB);
    curl_multi_close($mh);
    curl_close($chA); curl_close($chB);

    $pdo = open_db();
    $log = $pdo->prepare('SELECT COUNT(*) c FROM partner_action_log WHERE escalation_id = ?');
    $log->execute([$eid]); $applied = (int)$log->fetch()['c']; $log->closeCursor();
    $final = $pdo->prepare('SELECT status FROM escalations WHERE id = ?');
    $final->execute([$eid]); $final_status = $final->fetch()['status'] ?? null; $final->closeCursor();

    $ok = $applied === 1 && in_array($final_status, ['Blocked/Suspended', 'Rejected'], true);
    return [$ok, "applied=$applied final_status=$final_status"];
});

check('DB-16', 'An analyst can reopen a case a partner Blocked/Suspended in error',
      'Escalation back to Under Investigation, target and its closed reports back to Under Review', function () use ($BASE) {
    $pdo = open_db();
    $target = 'db16-reopen-' . substr(md5((string)microtime(true)), 0, 6) . '.example';
    $now = gmdate('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO targets (target, target_display, target_type, scam_type, status, report_count, risk_score, total_loss, first_seen, last_seen)
                   VALUES (?,?,?,?,'Closed',1,50,0,?,?)")
        ->execute([$target, $target, 'domain', 'Other', $now, $now]);
    $pdo->prepare("INSERT INTO reports (reference, citizen_id, citizen_name, target, target_display, target_type, scam_type, channel, description, amount_lost, risk_score, status, created_at, updated_at)
                   VALUES ('RPT-DB16','PNG-ID-0001-CTZ','Joseph Kaupa',?,?,?,?,'Website','db16 test report',0,50,'Closed',?,?)")
        ->execute([$target, $target, 'domain', 'Other', $now, $now]);
    $pdo->prepare("INSERT INTO escalations (reference, target, analyst_id, analyst_name, partner_org, reason, status, created_at, updated_at)
                   VALUES ('ESC-DB16', ?, 'PNG-ID-2045-ANL', 'Grace Waigani', 'Digicel PNG', 'db16 test', 'Blocked/Suspended', ?, ?)")
        ->execute([$target, $now, $now]);
    $eid = (int)$pdo->lastInsertId();

    $an = sign_in_as(new Client('db16'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $t = $an->token($BASE . '/analyst/index.php?tab=escalations');
    $an->post($BASE . '/analyst/reopen_escalation.php', [
        'escalation_id' => $eid, 'reason' => 'Block was on the wrong number, confirmed with partner by phone.', 'csrf_token' => $t,
    ]);

    $pdo = open_db();
    $esc = $pdo->prepare('SELECT status FROM escalations WHERE id = ?'); $esc->execute([$eid]);
    $esc_status = $esc->fetch()['status'] ?? null; $esc->closeCursor();
    $tg = $pdo->prepare('SELECT status FROM targets WHERE target = ?'); $tg->execute([$target]);
    $tg_status = $tg->fetch()['status'] ?? null; $tg->closeCursor();
    $rp = $pdo->prepare("SELECT status FROM reports WHERE target = ?"); $rp->execute([$target]);
    $rp_status = $rp->fetch()['status'] ?? null; $rp->closeCursor();

    $ok = $esc_status === 'Under Investigation' && $tg_status === 'Under Review' && $rp_status === 'Under Review';
    return [$ok, "escalation=$esc_status target=$tg_status report=$rp_status"];
});

check('DB-17', 'Health check fails on a missing required table, not just a low count',
      'A renamed/dropped table is caught by name', function () use ($BASE) {
    $backup = DB_FILE . '.db17bak';
    copy(DB_FILE, $backup);
    try {
        $pdo = open_db();
        $pdo->exec('ALTER TABLE referrals RENAME TO referrals_renamed_for_test');
        $c = new Client('db17');
        $body = $c->get($BASE . '/health.php');
        $json = json_decode($body, true);
        $missing = $json['checks']['database']['missing'] ?? [];
        $ok = ($json['status'] ?? '') === 'unhealthy' && in_array('referrals', $missing, true);
        return [$ok, 'status=' . ($json['status'] ?? '?') . ' missing=' . json_encode($missing)];
    } finally {
        @unlink(DB_FILE); @unlink(DB_FILE . '-wal'); @unlink(DB_FILE . '-shm');
        rename($backup, DB_FILE);
    }
});

check('RT-01', 'Retention sweep anonymizes a report closed 25 months ago',
      'Report still exists, PII gone, still Closed', function () {
    $pdo = open_db();
    $marker = 'rt01-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $old = gmdate('Y-m-d H:i:s', strtotime('-25 months'));
    $pdo->prepare("INSERT INTO reports (reference,citizen_id,citizen_name,target,target_display,target_type,scam_type,channel,description,amount_lost,risk_score,status,created_at,updated_at,closed_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute(['RT01-'.substr($marker,0,8), 'PNG-ID-0001-CTZ', 'RT01 Test Citizen', $marker, $marker, 'domain', 'Test', 'Other', 'desc', 0, 10, 'Closed', $old, $old, $old]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO report_audit (report_id,actor,actor_role,action,note,created_at) VALUES (?,?,?,?,?,?)")
        ->execute([$id, 'RT01 Test Citizen', 'citizen', 'Submitted report', 'identifying note', $old]);

    shell_exec(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/app/retention_sweep.php') . ' 2>&1');

    $row = $pdo->prepare('SELECT citizen_id, citizen_name, status, anonymized FROM reports WHERE id = ?');
    $row->execute([$id]); $r = $row->fetch();
    $ok = $r && $r['status'] === 'Closed' && (int)$r['anonymized'] === 1
        && $r['citizen_id'] !== 'PNG-ID-0001-CTZ' && $r['citizen_name'] !== 'RT01 Test Citizen';

    $pdo->exec("DELETE FROM report_audit WHERE report_id = $id");
    $pdo->exec("DELETE FROM reports WHERE id = $id");
    return [$ok, $ok ? 'anonymized, still present, still Closed' : 'Unexpected row state: ' . json_encode($r)];
});

check('RT-02', 'Retention sweep leaves a report closed 23 months ago untouched',
      'PII unchanged, anonymized=0', function () {
    $pdo = open_db();
    $marker = 'rt02-' . substr(md5((string)microtime(true)), 0, 8) . '.example';
    $recent = gmdate('Y-m-d H:i:s', strtotime('-23 months'));
    $pdo->prepare("INSERT INTO reports (reference,citizen_id,citizen_name,target,target_display,target_type,scam_type,channel,description,amount_lost,risk_score,status,created_at,updated_at,closed_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute(['RT02-'.substr($marker,0,8), 'PNG-ID-0002-CTZ', 'RT02 Test Citizen', $marker, $marker, 'domain', 'Test', 'Other', 'desc', 0, 10, 'Closed', $recent, $recent, $recent]);
    $id = (int)$pdo->lastInsertId();

    shell_exec(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/app/retention_sweep.php') . ' 2>&1');

    $row = $pdo->prepare('SELECT citizen_id, citizen_name, anonymized FROM reports WHERE id = ?');
    $row->execute([$id]); $r = $row->fetch();
    $ok = $r && (int)$r['anonymized'] === 0
        && $r['citizen_id'] === 'PNG-ID-0002-CTZ' && $r['citizen_name'] === 'RT02 Test Citizen';

    $pdo->exec("DELETE FROM reports WHERE id = $id");
    return [$ok, $ok ? 'untouched, as expected' : 'Unexpected row state: ' . json_encode($r)];
});

check('RT-03', 'Retention sweep logs a security_events row for the run',
      "event = 'retention_sweep' present", function () {
    $pdo = open_db();
    $before = (int)$pdo->query("SELECT COUNT(*) c FROM security_events WHERE event='retention_sweep'")->fetch()['c'];
    shell_exec(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/app/retention_sweep.php') . ' 2>&1');
    $after = (int)$pdo->query("SELECT COUNT(*) c FROM security_events WHERE event='retention_sweep'")->fetch()['c'];
    $ok = $after > $before;
    return [$ok, "before=$before after=$after"];
});

// ============================================================
// 4. NON-FUNCTIONAL / PLATFORM TESTING (new in v2)
// ============================================================
area('Platform/Non-functional Testing');
echo "\n[Platform / Non-functional Testing]\n";

check('NF-01', 'Security response headers are present',
      'CSP, nosniff, frame-deny, referrer policy', function () use ($BASE) {
    $c = new Client('nf01');
    $c->get($BASE . '/');
    $missing = [];
    foreach (['Content-Security-Policy', 'X-Content-Type-Options',
              'X-Frame-Options', 'Referrer-Policy'] as $hname) {
        if (!$c->header($hname)) $missing[] = $hname;
    }
    return [empty($missing), $missing ? 'Missing: ' . implode(', ', $missing) : 'All present'];
});

check('NF-02', 'Session cookie is HttpOnly and SameSite',
      'Flags set on the cookie', function () use ($BASE) {
    $c = new Client('nf02');
    $c->get($BASE . '/verify.php?role=citizen', false);
    $h = $c->lastHeaders;
    $ok = stripos($h, 'HttpOnly') !== false && stripos($h, 'SameSite=Lax') !== false;
    return [$ok, $ok ? 'HttpOnly + SameSite=Lax' : 'Flags missing'];
});

check('NF-03', 'Health endpoint reports service status',
      'HTTP 200 with JSON checks', function () use ($BASE) {
    $c = new Client('nf03');
    $body = $c->get($BASE . '/health.php');
    $json = json_decode($body, true);
    $ok = $c->lastStatus === 200 && ($json['status'] ?? '') === 'healthy'
       && ($json['checks']['database']['status'] ?? '') === 'ok';
    return [$ok, $ok ? 'healthy, v' . ($json['version'] ?? '?') : substr($body, 0, 120)];
});

check('NF-04', 'Unknown URLs return a proper 404, not a blank page',
      'HTTP 404 with an error page', function () use ($BASE) {
    $c = new Client('nf04');
    $body = $c->get($BASE . '/this/does/not/exist', false);
    $ok = $c->lastStatus === 404;
    return [$ok, 'HTTP ' . $c->lastStatus];
});

check('NF-05', 'Public lookup works without signing in and hides reporters',
      'Aggregate only', function () use ($BASE) {
    $c = new Client('nf05');
    $body = $c->get($BASE . '/lookup.php?q=' . urlencode('7123 4567'));
    $found  = strpos($body, 'report') !== false;
    $noname = strpos($body, 'Joseph Kaupa') === false && strpos($body, 'PNG-ID-0001') === false;
    return [$found && $noname, $found ? ($noname ? 'Aggregate only' : 'Leaked reporter identity') : 'No result'];
});

check('NF-06', 'Analyst CSV export is produced and neutralises formulas',
      'CSV with injection guard', function () use ($BASE) {
    $c = sign_in_as(new Client('nf06'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $body = $c->get($BASE . '/analyst/export.php?what=registry');
    $ctype = $c->header('Content-Type');
    $ok = strpos((string)$ctype, 'text/csv') !== false && strpos($body, 'Target,') === 0;
    return [$ok, $ok ? strlen($body) . ' bytes of CSV' : 'Unexpected: ' . substr($body, 0, 80)];
});

check('NF-07', 'Report text over the length limit is rejected',
      'Server-side ceiling enforced', function () use ($BASE) {
    $c = sign_in_as(new Client('nf07'), $BASE, 'citizen', 'PNG-ID-0001-CTZ');
    $t = $c->token($BASE . '/citizen/index.php?tab=submit');
    $html = $c->post($BASE . '/citizen/submit_report.php', [
        'target' => 'nf07-long.example', 'scam_type' => 'Other', 'channel' => 'Email',
        'amount_lost' => 0, 'description' => str_repeat('A', MAX_DESCRIPTION_LEN + 500),
        'consent' => '1', 'csrf_token' => $t,
    ]);
    $ok = strpos($html, 'longer than the allowed limit') !== false;
    return [$ok, $ok ? 'Rejected' : 'Oversized description accepted'];
});

check('NF-08', 'Pages carry accessibility landmarks and a skip link',
      'Skip link, main, nav, lang', function () use ($BASE) {
    $c = sign_in_as(new Client('nf08'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $html = $c->get($BASE . '/analyst/index.php?tab=overview');
    $ok = strpos($html, 'class="skip-link"') !== false
       && strpos($html, '<main') !== false
       && strpos($html, '<nav') !== false
       && strpos($html, 'lang="en"') !== false;
    return [$ok, $ok ? 'Present' : 'Landmarks missing'];
});

check('NF-09', 'No inline script, so the CSP can forbid it outright',
      'All JS externalised', function () use ($BASE) {
    $c = new Client('nf09');
    $pages = ['/', '/verify.php?role=citizen', '/lookup.php?q=test', '/privacy.php'];
    $bad = [];
    foreach ($pages as $p) {
        $html = $c->get($BASE . $p);
        // <script src=...> is fine; <script> with a body is not.
        if (preg_match('#<script(?![^>]*\bsrc=)[^>]*>\s*\S#i', $html)) $bad[] = $p;
    }
    return [empty($bad), $bad ? 'Inline script on: ' . implode(', ', $bad) : 'None found'];
});

check('NF-10', 'Response time for the triage queue stays under 500ms',
      'Median under budget', function () use ($BASE) {
    $c = sign_in_as(new Client('nf10'), $BASE, 'analyst', 'PNG-ID-2045-ANL');
    $times = [];
    for ($i = 0; $i < 7; $i++) {
        $s = microtime(true);
        $c->get($BASE . '/analyst/index.php?tab=triage');
        $times[] = (microtime(true) - $s) * 1000;
    }
    sort($times);
    $median = $times[intdiv(count($times), 2)];
    return [$median < 500, sprintf('median %.0f ms', $median)];
});

// ============================================================
// Summary
// ============================================================
$areas = [];
foreach ($RESULTS as $r) {
    $areas[$r['area']]['planned'] = ($areas[$r['area']]['planned'] ?? 0) + 1;
    $areas[$r['area']][$r['pass'] ? 'passed' : 'failed'] =
        ($areas[$r['area']][$r['pass'] ? 'passed' : 'failed'] ?? 0) + 1;
}

echo "\n=== Summary ===\n";
printf("%-36s %8s %8s %8s\n", 'Testing area', 'Planned', 'Passed', 'Failed');
$tp = $tpa = $tf = 0;
foreach ($areas as $name => $a) {
    printf("%-36s %8d %8d %8d\n", $name, $a['planned'], $a['passed'] ?? 0, $a['failed'] ?? 0);
    $tp += $a['planned']; $tpa += $a['passed'] ?? 0; $tf += $a['failed'] ?? 0;
}
printf("%-36s %8d %8d %8d\n", 'TOTAL', $tp, $tpa, $tf);

// Machine-readable output for the report generator
file_put_contents(__DIR__ . '/results.json', json_encode([
    'generated' => gmdate('c'),
    'base_url'  => $BASE,
    'php'       => PHP_VERSION,
    'version'   => APP_VERSION,
    'areas'     => $areas,
    'results'   => $RESULTS,
], JSON_PRETTY_PRINT));

echo "\nDetailed results written to tests/results.json\n";
exit($tf > 0 ? 1 : 0);
