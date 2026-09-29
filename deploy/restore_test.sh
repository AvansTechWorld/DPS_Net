#!/bin/bash
# ============================================================
# DPS Net — restore test (§4c)
#
# An untested backup is a hope, not a backup. This script proves
# the LATEST backup file actually restores into a working
# instance by pointing a scratch copy of the app at it and
# running the real test suite against that scratch instance --
# not just checking that the .sqlite file opens.
#
# Exit code: 0 = restore verified good, 1 = restore is bad.
# Run weekly via cron (see deploy/crontab.example).
# ============================================================
set -euo pipefail

DIR="$(cd "$(dirname "$0")/.." && pwd)"
BACKUP_DIR="$DIR/storage/backups"
SCRATCH="$(mktemp -d)"
PORT=8099

cleanup() {
    [ -n "${SERVER_PID:-}" ] && kill "$SERVER_PID" 2>/dev/null || true
    rm -rf "$SCRATCH"
}
trap cleanup EXIT

LATEST=$(ls -t "$BACKUP_DIR"/dps_net-*.sqlite 2>/dev/null | head -n1 || true)
if [ -z "$LATEST" ]; then
    echo "RESTORE TEST FAILED: no backup files found in $BACKUP_DIR"
    exit 1
fi
echo "Testing restore of: $LATEST"

# Restore into a scratch storage directory -- never touch the real
# database or logs while testing.
mkdir -p "$SCRATCH/storage/logs"
cp "$LATEST" "$SCRATCH/storage/dps_net.sqlite"

# Boot a throwaway instance of the app pointed at the scratch copy.
DPS_NET_STORAGE="$SCRATCH/storage" \
    php -S 127.0.0.1:$PORT -t "$DIR/public_html" "$DIR/public_html/router.php" \
    > "$SCRATCH/server.log" 2>&1 &
SERVER_PID=$!

# Wait for the server to come up (max 5s).
for i in $(seq 1 25); do
    if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then break; fi
    sleep 0.2
done

# Run the real suite against the restored data. The suite's own
# open_db() helper connects directly via DB_FILE (built from
# DPS_NET_STORAGE), bypassing the HTTP server entirely for some
# checks -- so this env var must be set for THIS process too, not
# just the server above, or the two halves of the suite point at
# two different files. Note this will ADD/REMOVE marker rows in
# the scratch copy as tests run -- that's fine, it's a throwaway
# copy, never the live database.
if DPS_NET_STORAGE="$SCRATCH/storage" php "$DIR/tests/run_tests.php" "http://127.0.0.1:$PORT"; then
    echo "RESTORE TEST PASSED: $LATEST restores into a working, fully-functional instance."
    exit 0
else
    echo "RESTORE TEST FAILED: $LATEST restored but the test suite did not pass against it."
    echo "--- scratch server log ---"
    cat "$SCRATCH/server.log"
    exit 1
fi
