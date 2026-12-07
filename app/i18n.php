<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

/**
 * Internationalization (i18n) support.
 *
 * Language files live in /lang/{code}.php and return associative arrays.
 * Falls back to English if a key is missing in the active language.
 *
 * Usage in views:
 *   echo __('landing.tagline');        // returns translated string
 *   echo __('report.submitted', ['ref' => 'RPT-00001']);  // with placeholders
 */

$GLOBALS['_dps_lang'] = 'en';
$GLOBALS['_dps_translations'] = [];
$GLOBALS['_dps_fallback'] = [];

function i18n_init($lang_code = null) {
    $lang_code = $lang_code ?: (client_config('locale.language') ?: 'en');
    $GLOBALS['_dps_lang'] = $lang_code;

    // Load fallback (English)
    $fallback_file = APP_ROOT . '/lang/en.php';
    if (file_exists($fallback_file)) {
        $GLOBALS['_dps_fallback'] = require $fallback_file;
    }

    // Load active language
    if ($lang_code !== 'en') {
        $lang_file = APP_ROOT . '/lang/' . preg_replace('/[^a-z]/', '', $lang_code) . '.php';
        if (file_exists($lang_file)) {
            $GLOBALS['_dps_translations'] = require $lang_file;
        }
    }
}

function __($key, $replacements = []) {
    // Dot-notation key lookup
    $parts = explode('.', $key);
    $value = null;

    // Try active language first
    $arr = $GLOBALS['_dps_translations'];
    foreach ($parts as $part) {
        if (is_array($arr) && isset($arr[$part])) {
            $arr = $arr[$part];
        } else {
            $arr = null;
            break;
        }
    }
    if (is_string($arr)) $value = $arr;

    // Fallback to English
    if ($value === null) {
        $arr = $GLOBALS['_dps_fallback'];
        foreach ($parts as $part) {
            if (is_array($arr) && isset($arr[$part])) {
                $arr = $arr[$part];
            } else {
                $arr = null;
                break;
            }
        }
        if (is_string($arr)) $value = $arr;
    }

    // Return key if no translation found
    if ($value === null) return $key;

    // Replace placeholders :key
    foreach ($replacements as $k => $v) {
        $value = str_replace(':' . $k, (string)$v, $value);
    }
    return $value;
}

function current_lang() {
    return $GLOBALS['_dps_lang'];
}

function available_languages() {
    $langs = [];
    foreach (glob(APP_ROOT . '/lang/*.php') as $file) {
        $code = basename($file, '.php');
        $langs[$code] = $code;
    }
    return $langs;
}