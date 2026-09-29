<?php
// ============================================================
// DPS Net — demo data reset (§8b)
//
// Wipes and reseeds the database with the fixed demo dataset that
// ships in app/schema.php. CLI-invokable only, and it refuses to
// run at all unless DPS_NET_ENV=demo is set explicitly -- this
// script's entire purpose is destroying data, so the one thing it
// must never do is destroy real data because someone ran it on the
// wrong box.
// ============================================================

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('DPS_NET', true);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

if (getenv('DPS_NET_ENV') !== 'demo') {
    fwrite(STDERR, "Refusing to run: DPS_NET_ENV is not set to 'demo'.\n");
    fwrite(STDERR, "This script destroys the entire database. Set DPS_NET_ENV=demo\n");
    fwrite(STDERR, "explicitly if this really is a disposable demo instance.\n");
    exit(1);
}

// Log the reset BEFORE wiping -- the event needs to survive the wipe,
// so it goes into the fresh database.
$actor = 'cli';

if (file_exists(DB_FILE)) {
    @unlink(DB_FILE);
    @unlink(DB_FILE . '-wal');
    @unlink(DB_FILE . '-shm');
}

// Reconnecting triggers ensure_database_ready(), which recreates the
// schema and reseeds the fixed demo dataset from app/schema.php.
ensure_database_ready();
$pdo = db();
$pdo->prepare(
    'INSERT INTO security_events (event, severity, actor, ip_hash, detail, created_at)
     VALUES (?,?,?,?,?,?)'
)->execute(['demo_reset', 'info', $actor, null, 'Database wiped and reseeded via reset_demo_data.php', now_dt()]);

$report_count = (int)db_val('SELECT COUNT(*) FROM reports');
$user_count   = (int)db_val('SELECT COUNT(*) FROM sevis_directory');

printf(
    "Demo data reset complete.\n  Reports seeded:  %d\n  Directory rows:  %d\n",
    $report_count, $user_count
);
