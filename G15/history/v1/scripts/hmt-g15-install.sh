#!/bin/sh
# HMT-G15-ADAY safe staging installer.
# SAFETY: This script performs NO server contact, NO SSH/SFTP, NO database access,
# NO WordPress admin actions, NO network calls. It only copies files into a target
# plugins directory YOU point it to, on a host you control, with a backup + rollback.
# It NEVER touches protected systems, never reads API keys/passwords, never changes
# Travelpayouts, never alters staging noindex, never modifies business data.
#
# Usage:
#   HMT_TARGET_PLUGINS=/path/to/wp-content/plugins  ./hmt-g15-install.sh [--dry-run] [--yes]
#
set -eu

DRY_RUN=0; YES=0
for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY_RUN=1 ;;
    --yes) YES=1 ;;
    *) echo "unknown arg: $arg" >&2; exit 2 ;;
  esac
done

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
SRC="$SCRIPT_DIR/../plugins"
TARGET="${HMT_TARGET_PLUGINS:-}"
STAMP=$(date -u +%Y%m%dT%H%M%SZ)
MANIFEST="$SCRIPT_DIR/../hashes/changed-new-sha256.txt"

# changed plugin folders shipped in this package
CHANGED="hmt-central-core hmt-zonguldak-egitim-gorsel hmt-g15-parity hmt-g15-home-parity"

# Protected systems that must never be modified (must not appear in our payload)
PROTECTED="hmt-holiday-planner holiday-planner hmt-health-zonguldak hmt-hastaneler hospitals hmt-main-map hmt-assistant hmt-asistan hmt-travel-center seyahat-merkezi hmt-directorist-ownership hmt-isletme-sahiplenme travelpayouts hmt-travelpayouts"

say() { echo "[hmt-g15-install] $*"; }

[ -n "$TARGET" ] || { echo "Set HMT_TARGET_PLUGINS to your wp-content/plugins directory." >&2; exit 2; }
[ -d "$SRC" ] || { echo "payload not found: $SRC" >&2; exit 2; }

# safety: target must be a plugins dir, not protected
case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in
  *protected*|*hmt-health-zonguldak*|*travelpayouts*|*hmt-main-map*|*hmt-assistan*|*asistan*) echo "refusing protected target" >&2; exit 3 ;;
esac

# verify payload integrity against shipped manifest (if present)
if [ -f "$MANIFEST" ]; then
  say "verifying payload sha256..."
  ( cd "$SRC" && shasum -a 256 -c "$MANIFEST" 2>/dev/null ) || { echo "payload integrity check FAILED" >&2; exit 4; }
fi

# confirm protected plugins are not in payload
for p in $PROTECTED; do
  if [ -e "$SRC/$p" ]; then echo "protected path in payload: $p" >&2; exit 5; fi
done

say "target: $TARGET"
say "changes: $CHANGED"
[ "$DRY_RUN" = 1 ] && say "DRY-RUN: no files will be written"

if [ "$DRY_RUN" != 1 ]; then
  if [ "$YES" != 1 ]; then
    printf "Type 'yes' to continue on STAGING (never live): "; read -r ans; [ "$ans" = "yes" ] || { echo aborted; exit 1; }
  fi
  BACKUP="$TARGET/.hmt-g15-backup-$STAMP"
  mkdir -p "$BACKUP"
  say "backing up existing -> $BACKUP"
  for plug in $CHANGED; do
    if [ -e "$TARGET/$plug" ]; then cp -R "$TARGET/$plug" "$BACKUP/$plug"; fi
  done
  # record rollback info
  echo "$STAMP" > "$BACKUP/.stamp"
  echo "$CHANGED" > "$BACKUP/.changed"
  echo "rollback dir: $BACKUP" | tee "$TARGET/.hmt-g15-last-backup"
fi

for plug in $CHANGED; do
  if [ "$DRY_RUN" = 1 ]; then say "would install $plug"; continue; fi
  # atomic-ish: copy to temp then swap
  TMP="$TARGET/.hmt-g15-tmp-$plug-$STAMP"
  rm -rf "$TMP"; cp -R "$SRC/$plug" "$TMP"
  rm -rf "$TARGET/$plug.old-$STAMP"
  [ -e "$TARGET/$plug" ] && mv "$TARGET/$plug" "$TARGET/$plug.old-$STAMP" || true
  mv "$TMP" "$TARGET/$plug"
  rm -rf "$TARGET/$plug.old-$STAMP"
done

say "done. Rollback with: HMT_TARGET_PLUGINS='$TARGET' $SCRIPT_DIR/hmt-g15-rollback.sh"
[ "$DRY_RUN" = 1 ] && say "(dry-run only; nothing written)"
exit 0
