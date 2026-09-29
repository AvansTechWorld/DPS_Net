<?php
// ============================================================
// DPS Net (Scam Reporter) — application configuration
//
// This file lives in /app, which sits OUTSIDE the document root
// (/public_html). Nothing here is reachable by URL under any web
// server configuration, which is the structural fix for the file
// exposure recorded as ST-12 / DB-06 in the Task 2 testing report.
// ============================================================

if (!defined('DPS_NET')) {
    // Defence in depth: even if this file were somehow placed back
    // inside a served directory, requesting it directly does nothing.
    http_response_code(404);
    exit;
}

define('APP_NAME',     'DPS Net');
define('APP_LONG_NAME', 'Data Protection Service Network');
define('APP_PUBLIC_NAME', 'Scam Reporter');
define('APP_VERSION',  '2.0.0');

define('APP_ROOT',   dirname(__DIR__));
define('WEB_ROOT',   APP_ROOT . '/public_html');
define('STORAGE_DIR', getenv('DPS_NET_STORAGE') ?: APP_ROOT . '/storage');
define('DB_FILE',    STORAGE_DIR . '/dps_net.sqlite');
define('LOG_DIR',    STORAGE_DIR . '/logs');

// Session policy
define('SESSION_NAME',         'DPSNETSID');
define('SESSION_IDLE_SECONDS', 30 * 60);       // inactivity timeout
define('SESSION_MAX_SECONDS',  8 * 60 * 60);   // absolute lifetime

// Rate limiting (requests allowed per window, per identity+IP bucket)
define('RATE_LOGIN_MAX',    8);
define('RATE_LOGIN_WINDOW', 300);   // 5 minutes
define('RATE_SUBMIT_MAX',   10);
define('RATE_SUBMIT_WINDOW', 3600); // 1 hour

// Input length ceilings, enforced server-side
define('MAX_TARGET_LEN',      120);
define('MAX_DESCRIPTION_LEN', 4000);
define('MAX_NOTE_LEN',        1000);
define('MAX_REASON_LEN',      1000);

// Data retention guidance surfaced in the UI (Data Governance and
// Protection Policy 2024 alignment).
define('RETENTION_MONTHS', 24);

// Show detailed errors on screen? Never in a deployed environment.
define('APP_DEBUG', getenv('DPS_NET_DEBUG') === '1');

// Emergency and agency contacts used across the interface
define('RPNGC_EMERGENCY', '117');
