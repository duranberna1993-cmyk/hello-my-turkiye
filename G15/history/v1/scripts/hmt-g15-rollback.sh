#!/bin/sh
# HMT-G15-ADAY safe rollback. Restores backups created by hmt-g15-install.sh.
# NO server contact, NO DB, NO network, NO protected systems. You run it locally on staging.
set -eu

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
TARGET="${HMT_TARGET_PLUGINS:-}"
BACKUP="${1:-}"

[ -n "$TARGET" ] || { echo "Set HMT_TARGET_PLUGINS." >&2; exit 2; }
if [ -z "$BACKUP" ]; then
  if [ -f "$TARGET/.hmt-g15-last-backup" ]; then
    BACKUP=$(sed -n 's/^rollback dir: //p' "$TARGET/.hmt-g15-last-backup" | head -n1)
  fi
fi
[ -n "$BACKUP" ] || { echo "backup dir required (arg1) or .hmt-g15-last-backup" >&2; exit 2; }
[ -d "$BACKUP" ] || { echo "backup not found: $BACKUP" >&2; exit 2; }

CHANGED=$(cat "$BACKUP/.changed" 2>/dev/null || echo "hmt-central-core hmt-zonguldak-egitim-gorsel hmt-g15-parity hmt-g15-home-parity")

for plug in $CHANGED; do
  echo "[rollback] restoring $plug"
  rm -rf "$TARGET/$plug"
  if [ -e "$BACKUP/$plug" ]; then cp -R "$BACKUP/$plug" "$TARGET/$plug"; fi
  # if plugin was newly added (hmt-g15-parity), removal restores prior state
done
echo "[rollback] complete from $BACKUP"
