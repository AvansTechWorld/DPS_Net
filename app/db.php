<?php
if (!defined('DPS_NET')) { http_response_code(404); exit; }

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    if (!is_dir(STORAGE_DIR)) @mkdir(STORAGE_DIR, 0770, true);
    if (!is_dir(LOG_DIR))     @mkdir(LOG_DIR, 0770, true);

    $is_new = !file_exists(DB_FILE);

    try {
        $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');   // concurrent readers
        $pdo->exec('PRAGMA busy_timeout = 5000');
        // Safe with WAL: fsyncs at checkpoints rather than every commit,
        // which is the standard production pairing for SQLite and a
        // large latency win under concurrent writers.
        $pdo->exec('PRAGMA synchronous = NORMAL');
        // 8MB page cache per connection — cheap, and meaningfully cuts
        // disk reads once the registry/escalations tables grow.
        $pdo->exec('PRAGMA cache_size = -8000');

        if ($is_new) {
            @chmod(DB_FILE, 0660);
            $sql = require APP_ROOT . '/app/schema.php';
            $pdo->exec($sql);
            app_log('INFO database initialised at ' . DB_FILE);
        }
    } catch (Throwable $e) {
        if ($is_new && file_exists(DB_FILE)) @unlink(DB_FILE);
        app_log('CRITICAL database setup failed: ' . $e->getMessage());
        render_error_page(
            'Service temporarily unavailable',
            'DPS Net could not open its database. If you are running this locally, check that '
            . 'PHP has the pdo_sqlite extension enabled and that the storage folder is writable.',
            503
        );
    }
    return $pdo;
}

// ---------------------------------------------------------
// v1 only built the database when a page happened to query it, so
// deleting the file and loading the landing page left the system in
// an inconsistent state (test DB-08). The bootstrap now calls this
// on EVERY request, whichever page is entered first, which makes
// initialisation deterministic.
// ---------------------------------------------------------
function ensure_database_ready() {
    $pdo = db();
    $ok = $pdo->query("SELECT COUNT(*) c FROM sqlite_master WHERE type='table' AND name='reports'")
              ->fetch()['c'] ?? 0;
    if (!$ok) {
        $pdo->exec(require APP_ROOT . '/app/schema.php');
        app_log('INFO database re-initialised (tables were missing)');
    }
    ensure_schema_migrations($pdo);
    return true;
}

// ---------------------------------------------------------
// Additive column migrations, run on every request via
// ensure_database_ready(). SQLite has no "ADD COLUMN IF NOT
// EXISTS", so each one checks pragma table_info first and is a
// no-op once applied. Keeping migrations here (rather than a
// separate runner) means a fresh clone always ends up on the
// current schema with zero manual steps.
// ---------------------------------------------------------
function ensure_schema_migrations(PDO $pdo) {
    $cols = $pdo->query("PRAGMA table_info(reports)")->fetchAll();
    $names = array_column($cols, 'name');

    if (!in_array('closed_at', $names, true)) {
        $pdo->exec('ALTER TABLE reports ADD COLUMN closed_at TEXT NULL');
        // Backfill: every report already sitting at Closed had its
        // updated_at set at close time (see triage_action.php,
        // update_status.php), so that's the best available closed_at.
        $pdo->exec("UPDATE reports SET closed_at = updated_at WHERE status = 'Closed' AND closed_at IS NULL");
    }
    if (!in_array('anonymized', $names, true)) {
        $pdo->exec('ALTER TABLE reports ADD COLUMN anonymized INTEGER NOT NULL DEFAULT 0');
    }
    if (!in_array('outcome', $names, true)) {
        // Citizen-facing closure reason, independent of the internal
        // `status` column. `status` stays exactly 'Closed' for every
        // closed report on purpose -- escalate.php and update_status.php
        // both branch on status != 'Closed', and widening that value
        // (e.g. to 'Closed - Action Taken') would silently break those
        // checks. `outcome` is purely additive and only changes what the
        // citizen reads on top of the same underlying status.
        // NULL  = not yet closed, or closed before this column existed.
        // 'action_taken'  = a partner blocked/suspended the target.
        // 'resolved'      = a partner resolved it by another means.
        // 'not_actionable'= dismissed at triage, insufficient to act on.
        $pdo->exec("ALTER TABLE reports ADD COLUMN outcome TEXT NULL CHECK (outcome IS NULL OR outcome IN ('action_taken','resolved','not_actionable'))");
    }

    // §6e: server-side UI preferences (currently just table density),
    // so the choice survives a new device/browser and can be applied
    // via a data-* attribute before first paint instead of flashing
    // the default layout and then snapping to the saved one client-side.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_preferences (
            national_id TEXT NOT NULL,
            preference_key TEXT NOT NULL,
            preference_value TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (national_id, preference_key)
        )"
    );
}

// Small convenience wrappers
function db_one($sql, $params = []) {
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_all($sql, $params = []) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function db_val($sql, $params = [], $default = 0) {
    $row = db_one($sql, $params);
    if (!$row) return $default;
    return array_values($row)[0];
}
