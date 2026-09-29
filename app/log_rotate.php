<?php
// ============================================================
// DPS Net — log rotation (§4a)
//
// app_log() (app/security.php) writes one file per day to
// storage/logs/app-YYYY-MM-DD.log forever. Left alone that's an
// unbounded disk leak. This script:
//   - gzips any app-*.log file older than 7 days
//   - deletes any app-*.log(.gz) file older than 30 days
//
// CLI-invokable only. Run daily via cron (see deploy/crontab.example).
// Idempotent: an already-gzipped file is left alone; nothing errors
// on a second run with nothing new to do.
// ============================================================

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('DPS_NET', true);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$now = time();
$gzip_after_days   = 7;
$delete_after_days = 30;

$gzipped = 0;
$deleted = 0;

if (!is_dir(LOG_DIR)) {
    echo "Log rotate: " . LOG_DIR . " does not exist yet, nothing to do.\n";
    exit(0);
}

foreach (glob(LOG_DIR . '/app-*.log') as $path) {
    $age_days = ($now - filemtime($path)) / 86400;

    if ($age_days >= $delete_after_days) {
        @unlink($path);
        $deleted++;
        continue;
    }
    if ($age_days >= $gzip_after_days) {
        $gz_path = $path . '.gz';
        $data = file_get_contents($path);
        if ($data !== false && file_put_contents($gz_path, gzencode($data, 9)) !== false) {
            @unlink($path);
            $gzipped++;
        }
    }
}

// Already-gzipped files still age out at the delete threshold.
foreach (glob(LOG_DIR . '/app-*.log.gz') as $path) {
    $age_days = ($now - filemtime($path)) / 86400;
    if ($age_days >= $delete_after_days) {
        @unlink($path);
        $deleted++;
    }
}

printf("Log rotate complete: %d file(s) gzipped, %d file(s) deleted.\n", $gzipped, $deleted);
