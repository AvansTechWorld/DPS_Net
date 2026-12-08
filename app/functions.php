<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

// ---------------------------------------------------------
// Output escaping and formatting
// ---------------------------------------------------------
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------
// Sidebar nav icons. Fixed, hand-picked set — not user input,
// so the SVG is trusted and echoed raw. Every icon is purely a
// scanning aid: the text label is always present alongside it,
// so each icon carries aria-hidden="true" rather than its own
// accessible name. Inline SVG (no icon font) to stay consistent
// with the no-web-fonts performance stance the rest of the app
// already takes.
// ---------------------------------------------------------
function nav_icon($key, $class = 'nav-icon') {
    // One icon set for the sidebar AND the mobile tab bar, so the same
    // destination never shows two different glyphs. Stroke styling lives
    // on the <svg> (see .nav-icon in style.css). Explicit width/height
    // attributes mean an icon can never balloon to fill its container if a
    // stylesheet is stale or fails to load.
    $icons = [
        'overview'    => '<rect x="4" y="4" width="7" height="7" rx="1.2"/><rect x="13" y="4" width="7" height="7" rx="1.2"/><rect x="4" y="13" width="7" height="7" rx="1.2"/><rect x="13" y="13" width="7" height="7" rx="1.2"/>',
        'submit'      => '<path d="M12 5v14M5 12h14"/>',
        'my_reports'  => '<path d="M6 4h9l3 3v13H6V4Z"/><path d="M9 10h6M9 13h6M9 16h4"/>',
        'search'      => '<circle cx="10.5" cy="10.5" r="6"/><path d="M15 15l5 5"/>',
        'queue'       => '<path d="M4 4h16v9l-3 7H7l-3-7V4Z"/><path d="M4 13h5l1.5 2h3L15 13h5"/>',
        'registry'    => '<ellipse cx="12" cy="5.5" rx="7" ry="2.5"/><path d="M5 5.5v6c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-6M5 11.5v6c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-6"/>',
        'escalations' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 16V8M8.5 11.5 12 8l3.5 3.5"/>',
        'referrals'   => '<path d="M14 4l6 4-6 4"/><path d="M20 8H10a6 6 0 0 0-6 6v2"/>',
        'security'    => '<path d="M12 3l7 3v6c0 4.6-3 8.4-7 9.5C8 20.4 5 16.6 5 12V6l7-3Z"/><path d="M9 12l2 2 4-4"/>',
        'history'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'menu'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    $body = $icons[$key] ?? '<circle cx="12" cy="12" r="8.5"/>';
    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" '
        . 'xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

function now_dt() {
    return gmdate('Y-m-d H:i:s');
}

// ---------------------------------------------------------
// UTC offsets computed in PHP rather than left as inline
// datetime('now', '-N days') calls in page queries. SQLite's
// datetime() modifier syntax is SQLite-specific; computing the
// cutoff here and passing it as a bound parameter means an
// eventual Postgres migration only has to change db.php and
// these two helpers, not every page that filters by date.
// ---------------------------------------------------------
function utc_days_ago($days) {
    return gmdate('Y-m-d H:i:s', time() - ((int)$days * 86400));
}

function utc_months_ago($months) {
    return gmdate('Y-m-d H:i:s', strtotime("-{$months} months"));
}

function fmt_date($dt) {
    $ts = strtotime($dt . ' UTC');
    if ($ts === false) return (string)$dt;
    $tz = APP_TIMEZONE;
    try {
        $dt_obj = new DateTime('@' . $ts);
        $dt_obj->setTimezone(new DateTimeZone($tz));
        return $dt_obj->format(APP_DATE_FORMAT);
    } catch (Exception $e) {
        // Fallback: UTC+10 (PNG default)
        return gmdate('d M Y, g:i A', $ts + 10 * 3600);
    }
}

function fmt_currency($amount) {
    return APP_CURRENCY_SYMBOL . number_format((float)$amount, APP_CURRENCY_DECIMALS);
}
// Backward compatibility alias
function fmt_kina($amount) {
    return fmt_currency($amount);
}

// ---------------------------------------------------------
// §6e: server-side UI preferences (density, so far). Reading this
// happens on every analyst page load, so it stays a single indexed
// lookup rather than anything heavier.
// ---------------------------------------------------------
function get_preference($national_id, $key, $default = null) {
    $val = db_val(
        'SELECT preference_value FROM user_preferences WHERE national_id = ? AND preference_key = ?',
        [$national_id, $key], null
    );
    return $val !== null ? $val : $default;
}

function set_preference($national_id, $key, $value) {
    $pdo = db();
    $pdo->prepare(
        'INSERT INTO user_preferences (national_id, preference_key, preference_value, updated_at)
         VALUES (?,?,?,?)
         ON CONFLICT(national_id, preference_key)
         DO UPDATE SET preference_value = excluded.preference_value, updated_at = excluded.updated_at'
    )->execute([$national_id, $key, $value, now_dt()]);
}

// ---------------------------------------------------------
// Case-folding that does not assume the mbstring extension is
// present. v1 called mb_strtolower unconditionally, which meant a
// fatal error on any PHP build without mbstring (test UT-05).
// ---------------------------------------------------------
function lower_str($s) {
    $s = (string)$s;
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($s, 'UTF-8');
    }
    return strtolower($s);
}

function str_len($s) {
    return function_exists('mb_strlen') ? mb_strlen((string)$s, 'UTF-8') : strlen((string)$s);
}

function str_cut($s, $len) {
    if (str_len($s) <= $len) return $s;
    return function_exists('mb_substr')
        ? mb_substr($s, 0, $len, 'UTF-8')
        : substr($s, 0, $len);
}

// ---------------------------------------------------------
// TARGET NORMALISATION
//
// v1 kept a leading "+" only when the reporter happened to type
// one, so "67570002222" and "+67570002222" became two separate
// registry entries for one real number (tests UT-03 and DB-04).
// Closing one left the other citizen's report stuck open forever.
//
// Every target now collapses to exactly one canonical string:
//   phone  -> E.164, always with a leading "+" (PNG country code
//             675 assumed for bare 7/8-digit local numbers)
//   domain -> lower-case, scheme/www/path/port stripped
//   handle -> lower-case, leading "@" stripped
// ---------------------------------------------------------
function classify_target($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return 'other';
    if (preg_match('/^[\+\(]?[0-9][0-9\s\-\(\)\.]{5,}$/', $raw)) return 'phone';
    if (strpos($raw, '@') === 0) return 'handle';
    if (preg_match('#^(https?://)?[a-z0-9\-]+(\.[a-z0-9\-]+)+(/|$|:)#i', $raw)) return 'domain';
    return 'other';
}

function normalize_target($raw) {
    $raw  = trim((string)$raw);
    $type = classify_target($raw);

    if ($type === 'phone') {
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') return '';
        // International access prefixes written as 00 or 011
        if (strpos($digits, '00') === 0)   $digits = substr($digits, 2);
        elseif (strpos($digits, '011') === 0) $digits = substr($digits, 3);
        $cc = defined('APP_COUNTRY_CODE') ? APP_COUNTRY_CODE : '675';
        $cc_len = strlen($cc);
        // Bare local numbers (7 or 8 digits) get the country code.
        // Guarded on NOT already starting with the country code.
        if ((strlen($digits) === 8 || strlen($digits) === 7) && substr($digits, 0, $cc_len) !== $cc) {
            $digits = $cc . $digits;
        }
        // The "+" is now unconditional, so a number typed with one and
        // a number typed without one produce an identical key.
        return '+' . $digits;
    }

    if ($type === 'handle') {
        return '@' . lower_str(ltrim($raw, '@'));
    }

    if ($type === 'domain') {
        $s = lower_str($raw);
        $s = preg_replace('#^[a-z]+://#', '', $s);   // scheme
        $s = preg_replace('#[/?\#].*$#', '', $s);    // path/query/fragment
        $s = preg_replace('#:\d+$#', '', $s);        // port
        $s = preg_replace('#^www\.#', '', $s);       // www.
        return rtrim($s, '.');
    }

    return lower_str($raw);
}

// Human-readable rendering of a canonical target.
function display_target($canonical) {
    $canonical = (string)$canonical;
    $cc = defined('APP_COUNTRY_CODE') ? APP_COUNTRY_CODE : '675';
    $cc_len = strlen($cc);
    $local_len = strlen($canonical) - 1 - $cc_len; // digits after country code
    if (strpos($canonical, '+' . $cc) === 0 && $local_len >= 7 && $local_len <= 9) {
        return '+' . $cc . ' ' . substr($canonical, $cc_len + 1, 4) . ' ' . substr($canonical, $cc_len + 5);
    }
    return $canonical;
}

// ---------------------------------------------------------
// Risk scoring — gives triage officers an evidence-based
// ordering instead of a plain first-in-first-out queue.
// ---------------------------------------------------------
function scam_type_weight($type) {
    $defaults = [
        'Investment Scam'            => 30,
        'Mobile Money Fraud'         => 28,
        'Identity Theft'             => 26,
        'SMS Phishing'               => 22,
        'Social Media Impersonation' => 20,
        'Employment Scam'            => 18,
        'Romance Scam'               => 18,
        'Other'                      => 12,
    ];
    if (function_exists('client_config')) {
        $w = client_config('risk.scam_type_weights', $defaults);
        return $w[$type] ?? (int) client_config('risk.default_weight', 12);
    }
    return $defaults[$type] ?? 12;
}

function calculate_risk_score($scam_type, $report_count, $amount_lost, $days_active = 0) {
    $score  = scam_type_weight($scam_type);
    $score += min(40, max(0, ((int)$report_count - 1) * 10));   // corroboration
    if ($amount_lost >= 5000)      $score += 20;
    elseif ($amount_lost >= 1000)  $score += 14;
    elseif ($amount_lost > 0)      $score += 7;
    if ($days_active >= 14)        $score += 8;
    elseif ($days_active >= 7)     $score += 4;
    return max(0, min(100, (int)round($score)));
}

function risk_band($score) {
    if ($score >= 70) return 'Critical';
    if ($score >= 50) return 'High';
    if ($score >= 30) return 'Medium';
    return 'Low';
}

function risk_class($score) {
    if ($score >= 70) return 'badge-red';
    if ($score >= 50) return 'badge-amber';
    if ($score >= 30) return 'badge-teal';
    return 'badge-grey';
}

// ---------------------------------------------------------
// Status helpers
// ---------------------------------------------------------
function badge_class($status) {
    $map = [
        'Submitted'          => 'badge-grey',
        'Under Review'       => 'badge-amber',
        'Escalated'          => 'badge-teal',
        'Closed'             => 'badge-closed',
        'Received'           => 'badge-grey',
        'Under Investigation'=> 'badge-amber',
        'Blocked/Suspended'  => 'badge-teal',
        'Resolved'           => 'badge-green',
        'Rejected'           => 'badge-rejected',
    ];
    return $map[$status] ?? 'badge-grey';
}

function report_status_rank($status) {
    $order = ['Submitted' => 0, 'Under Review' => 1, 'Escalated' => 2, 'Closed' => 3];
    return $order[$status] ?? 0;
}

// ---------------------------------------------------------
// What a citizen actually sees for a closed report or target.
// `status` stays a flat 'Closed' everywhere else in the system
// (see the migration comment on the `outcome` column in db.php)
// -- this is the one place that outcome gets translated into an
// honest, specific answer instead of a bare "Closed" badge. A
// citizen who was told "Closed" with no further detail has no
// way to tell a suspended scam number apart from a shrug.
// ---------------------------------------------------------
function citizen_status_display($status, $outcome) {
    if ($status === 'Closed') {
        switch ($outcome) {
            case 'action_taken':
                return ['label' => 'Action taken', 'class' => 'badge-green'];
            case 'resolved':
                return ['label' => 'Resolved', 'class' => 'badge-green'];
            case 'not_actionable':
                return ['label' => 'Reviewed \xe2\x80\x94 no action taken', 'class' => 'badge-closed'];
            default:
                // Closed before the outcome column existed -- keep the
                // old, plain label rather than guess at a reason.
                return ['label' => 'Closed', 'class' => 'badge-closed'];
        }
    }
    return ['label' => $status, 'class' => badge_class($status)];
}

function citizen_report_status($report) {
    return citizen_status_display($report['status'], $report['outcome'] ?? null);
}

function escalation_is_terminal($status) {
    return in_array($status, ['Blocked/Suspended', 'Resolved', 'Rejected'], true);
}

// A terminal outcome is not the same thing as a resolved one. "Rejected"
// means the partner declined to act -- it must never trigger the same
// citizen/registry closure as an actual containment outcome.
function escalation_is_resolved($status) {
    return in_array($status, ['Blocked/Suspended', 'Resolved'], true);
}

function report_reference($id) {
    return 'RPT-' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
}

function escalation_reference($id) {
    return 'ESC-' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
}

// ---------------------------------------------------------
// Data minimisation: national IDs are never shown in full to
// anyone but their owner. Aligns with the Data Governance and
// Protection Policy 2024 principle of least disclosure.
// ---------------------------------------------------------
function mask_national_id($id) {
    $id = (string)$id;
    if (preg_match('/^(PNG-ID-)(\d+)(-[A-Z]{3})$/', $id, $m)) {
        return $m[1] . str_repeat('*', strlen($m[2])) . $m[3];
    }
    if (strlen($id) <= 4) return str_repeat('*', strlen($id));
    return substr($id, 0, 3) . str_repeat('*', max(0, strlen($id) - 6)) . substr($id, -3);
}

// ---------------------------------------------------------
// Reference data
// ---------------------------------------------------------
function scam_types() {
    $defaults = ['SMS Phishing', 'Mobile Money Fraud', 'Investment Scam',
        'Social Media Impersonation', 'Identity Theft', 'Employment Scam',
        'Romance Scam', 'Other'];
    return function_exists('client_config') ? client_config('reference.scam_types', $defaults) : $defaults;
}

function report_channels() {
    $defaults = ['SMS', 'Phone Call', 'Social Media', 'Website', 'Email',
        'Messaging App', 'In Person', 'Other'];
    return function_exists('client_config') ? client_config('reference.report_channels', $defaults) : $defaults;
}

function partner_orgs() {
    $defaults = ['Digicel PNG', 'Vodafone PNG', 'Telikom PNG',
        'BSP Financial Group', 'Bank of Papua New Guinea',
        'Securities Commission of PNG', 'NICTA'];
    return function_exists('client_config') ? client_config('reference.partner_orgs', $defaults) : $defaults;
}

function referral_agencies() {
    $defaults = ['RPNGC Cybercrime Unit', 'PNGCERT', 'National Cyber Security Centre'];
    return function_exists('client_config') ? client_config('reference.referral_agencies', $defaults) : $defaults;
}

// ---------------------------------------------------------
// Flash messages and redirects
// ---------------------------------------------------------
function flash_set($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function flash_get() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function redirect($url) {
    // Only ever redirect to a relative path inside this application,
    // so a crafted parameter can never bounce a user off-site.
    if (preg_match('#^[a-z]+:|^//#i', $url)) {
        $url = 'index.php';
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Convert a hex color (#RGB or #RRGGBB) to "r, g, b" (decimal) for use
 * in rgba() CSS values. Falls back to "0, 0, 0" on bad input.
 */
function hex_to_rgb(string $hex): string {
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '0, 0, 0';
    }
    return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
}

/**
 * Inline <style> block that wires the client-config brand colors
 * (APP_PRIMARY_COLOR / APP_ACCENT_COLOR) into the CSS custom properties,
 * overriding the static defaults in theme-light.css / theme-dark.css.
 * Emit right after the theme CSS <link>s in <head>.
 */
function client_theme_style(): string {
    $primary = defined('APP_PRIMARY_COLOR') ? APP_PRIMARY_COLOR : '#1D4E89';
    $accent  = defined('APP_ACCENT_COLOR')  ? APP_ACCENT_COLOR  : '#C9A227';
    $prgb    = hex_to_rgb($primary);
    $out  = "<style id=\"client-theme\">\n";
    $out .= ":root, :root[data-theme=\"light\"] {\n";
    $out .= "  --accent: {$primary};\n";
    $out .= "  --accent-tint: rgba({$prgb}, 0.12);\n";
    $out .= "  --color-primary: {$primary};\n";
    $out .= "  --color-accent: {$accent};\n";
    $out .= "}\n";
    $out .= "@media (prefers-color-scheme: dark) {\n";
    $out .= "  :root:not([data-theme=\"light\"]) {\n";
    $out .= "    --accent: {$primary};\n";
    $out .= "    --accent-tint: rgba({$prgb}, 0.12);\n";
    $out .= "    --color-primary: {$primary};\n";
    $out .= "    --color-accent: {$accent};\n";
    $out .= "  }\n";
    $out .= "}\n";
    $out .= ":root[data-theme=\"dark\"] {\n";
    $out .= "  --accent: {$primary};\n";
    $out .= "  --accent-tint: rgba({$prgb}, 0.12);\n";
    $out .= "  --color-primary: {$primary};\n";
    $out .= "  --color-accent: {$accent};\n";
    $out .= "}\n";
    $out .= "</style>\n";
    return $out;
}
