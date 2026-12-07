<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

/**
 * Minimal action/filter hook system (WordPress-style).
 *
 * Allows plugins, modules, and client customisations to hook into
 * business logic without modifying core files.
 *
 * Usage:
 *   do_action('report_submitted', $report);
 *   $score = apply_filters('risk_score', $score, $scam_type, $report_count);
 */

// Registered callbacks: [hook_name => [[callback, priority], ...]]
$GLOBALS['_dps_hooks'] = [];

function add_action($hook, $callback, $priority = 10) {
    $GLOBALS['_dps_hooks'][$hook][] = ['cb' => $callback, 'priority' => $priority];
    // Sort by priority
    usort($GLOBALS['_dps_hooks'][$hook], function ($a, $b) {
        return $a['priority'] <=> $b['priority'];
    });
}

function do_action($hook, ...$args) {
    if (empty($GLOBALS['_dps_hooks'][$hook])) return;
    foreach ($GLOBALS['_dps_hooks'][$hook] as $entry) {
        call_user_func_array($entry['cb'], $args);
    }
}

function add_filter($hook, $callback, $priority = 10) {
    add_action($hook, $callback, $priority);
}

function apply_filters($hook, $value, ...$args) {
    if (empty($GLOBALS['_dps_hooks'][$hook])) return $value;
    foreach ($GLOBALS['_dps_hooks'][$hook] as $entry) {
        $value = call_user_func_array($entry['cb'], array_merge([$value], $args));
    }
    return $value;
}

function has_action($hook) {
    return !empty($GLOBALS['_dps_hooks'][$hook]);
}

function remove_action($hook, $callback) {
    if (empty($GLOBALS['_dps_hooks'][$hook])) return;
    $GLOBALS['_dps_hooks'][$hook] = array_values(array_filter(
        $GLOBALS['_dps_hooks'][$hook],
        function ($entry) use ($callback) {
            return $entry['cb'] !== $callback;
        }
    ));
}