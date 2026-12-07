<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

/**
 * Client Configuration Loader
 *
 * Loads config/client.php (or config/client.{EDITION}.php), merges with
 * environment variables, and provides a global client_config() accessor.
 *
 * Precedence: env vars > client.php > client.example.php defaults
 */

$GLOBALS['_dps_client_config'] = null;

function load_client_config() {
    $config_file = APP_ROOT . '/config/client.php';
    if (!file_exists($config_file)) {
        $config_file = APP_ROOT . '/config/client.example.php';
    }
    $config = file_exists($config_file) ? require $config_file : [];

    // Allow edition-specific override
    $edition = $config['edition'] ?? 'core';
    $edition_file = APP_ROOT . '/config/client.' . $edition . '.php';
    if (file_exists($edition_file)) {
        $edition_config = require $edition_file;
        $config = array_replace_recursive($config, $edition_config);
    }

    // Environment variable overrides for secrets
    $env_overrides = [
        'brand.app_name'        => getenv('APP_NAME'),
        'brand.primary_color'   => getenv('APP_PRIMARY_COLOR'),
        'brand.accent_color'    => getenv('APP_ACCENT_COLOR'),
        'brand.emergency_number'=> getenv('EMERGENCY_NUMBER'),
        'locale.timezone'       => getenv('APP_TIMEZONE'),
        'locale.currency_code'  => getenv('CURRENCY_CODE'),
        'locale.currency_symbol'=> getenv('CURRENCY_SYMBOL'),
        'locale.language'       => getenv('APP_LANGUAGE'),
        'locale.country_code'   => getenv('COUNTRY_CODE'),
        'security.ip_salt'      => getenv('IP_SALT'),
        'database.driver'       => getenv('DB_DRIVER'),
        'database.host'         => getenv('DB_HOST'),
        'database.name'         => getenv('DB_NAME'),
        'auth.provider'         => getenv('AUTH_PROVIDER'),
        'auth.client_id'        => getenv('AUTH_CLIENT_ID'),
    ];

    foreach ($env_overrides as $path => $value) {
        if ($value === false || $value === '') continue;
        // Set nested value
        $keys = explode('.', $path);
        $ref = &$config;
        foreach ($keys as $i => $key) {
            if ($i === count($keys) - 1) {
                $ref[$key] = $value;
            } else {
                if (!isset($ref[$key]) || !is_array($ref[$key])) {
                    $ref[$key] = [];
                }
                $ref = &$ref[$key];
            }
        }
    }

    // Default ip_salt
    if (empty($config['security']['ip_salt'])) {
        $config['security']['ip_salt'] = 'dpsnet|change-me';
    }

    $GLOBALS['_dps_client_config'] = $config;
    return $config;
}

function client_config($path = null, $default = null) {
    if ($GLOBALS['_dps_client_config'] === null) {
        load_client_config();
    }
    if ($path === null) return $GLOBALS['_dps_client_config'];

    $keys = explode('.', $path);
    $val = $GLOBALS['_dps_client_config'];
    foreach ($keys as $key) {
        if (is_array($val) && array_key_exists($key, $val)) {
            $val = $val[$key];
        } else {
            return $default;
        }
    }
    return $val;
}

function config($path = null, $default = null) {
    return client_config($path, $default);
}

function feature_enabled($feature) {
    return (bool) client_config('features.' . $feature, false);
}

function edition() {
    return client_config('edition', 'core');
}

function is_edition($name) {
    return edition() === $name;
}

function edition_at_least($name) {
    $levels = ['core' => 0, 'business' => 1, 'enterprise' => 2];
    return ($levels[edition()] ?? 0) >= ($levels[$name] ?? 0);
}