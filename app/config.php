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

// Load client config early (before constants) so branding can be dynamic.
// config.php is loaded before client_config.php in bootstrap, so we
// read the client config file directly here for constant defaults.
$_client_cfg = [];
if (file_exists(dirname(__DIR__) . '/config/client.php')) {
    $_client_cfg = require dirname(__DIR__) . '/config/client.php';
} elseif (file_exists(dirname(__DIR__) . '/config/client.example.php')) {
    $_client_cfg = require dirname(__DIR__) . '/config/client.example.php';
}
$_brand = $_client_cfg['brand'] ?? [];
$_locale = $_client_cfg['locale'] ?? [];
$_retention = $_client_cfg['retention'] ?? [];
$_brand_emergency = $_brand['emergency_number'] ?? '117';
$_client_retention_months = $_retention['months'] ?? 24;

define('APP_NAME',     $_brand['app_name']        ?? 'DPS Net');
define('APP_LONG_NAME', $_brand['app_long_name']   ?? 'Data Protection Service Network');
define('APP_PUBLIC_NAME', $_brand['app_public_name'] ?? 'Scam Reporter');
define('APP_VERSION',  '2.1.0');
define('APP_EDITION',  $_client_cfg['edition'] ?? 'core');

// Brand assets
define('APP_LOGO',       $_brand['logo']             ?? 'assets/logo.svg');
define('APP_PRIMARY_COLOR', getenv('APP_PRIMARY_COLOR') ?: ($_brand['primary_color'] ?? '#1D4E89'));
define('APP_ACCENT_COLOR',  getenv('APP_ACCENT_COLOR')  ?: ($_brand['accent_color']  ?? '#C9A227'));
define('APP_TAGLINE',      $_brand['tagline']         ?? 'Report a scam, get it verified, get it stopped');
define('APP_COPYRIGHT',    $_brand['copyright']       ?? 'DPS Net');

// Locale
define('APP_TIMEZONE',    $_locale['timezone']       ?? 'Pacific/Port_Moresby');
define('APP_CURRENCY_CODE',   $_locale['currency_code']   ?? 'PGK');
define('APP_CURRENCY_SYMBOL', $_locale['currency_symbol'] ?? 'K');
define('APP_CURRENCY_DECIMALS', (int)($_locale['currency_decimals'] ?? 2));
define('APP_LANGUAGE',     $_locale['language']       ?? 'en');
define('APP_COUNTRY_CODE', $_locale['country_code']   ?? '675');
define('APP_DATE_FORMAT',  $_locale['date_format']    ?? 'd M Y, g:i A');

unset($_client_cfg, $_brand, $_locale, $_retention);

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

// Data retention guidance surfaced in the UI.
define('RETENTION_MONTHS', (int)($_client_retention_months ?? 24));

// Show detailed errors on screen? Never in a deployed environment.
define('APP_DEBUG', getenv('DPS_NET_DEBUG') === '1');

// Emergency and agency contacts used across the interface.
// Read from client config if available.
define('RPNGC_EMERGENCY', $_brand_emergency ?? '117');

unset($_client_retention_months, $_brand_emergency);
