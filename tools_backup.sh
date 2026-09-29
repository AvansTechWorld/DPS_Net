#!/bin/bash
# Consistent SQLite backup (safe while the app is running).
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
OUT="${1:-$DIR/storage/backups}"
mkdir -p "$OUT"
STAMP=$(date -u +%Y%m%d-%H%M%S)
php -r '
$src = $argv[1]; $dst = $argv[2];
$pdo = new PDO("sqlite:$src");
$pdo->exec("VACUUM INTO " . $pdo->quote($dst));
echo "Backup written to $dst\n";
' "$DIR/storage/dps_net.sqlite" "$OUT/dps_net-$STAMP.sqlite"
