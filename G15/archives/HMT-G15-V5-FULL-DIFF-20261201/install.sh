#!/bin/sh
# HMT-G15 V5 full candidate diff installer (37 files: 31 modified + 6 added).
#
# Safety rules enforced by this script:
#   * Every server-side BEFORE hash must match before ANY write. No match, no write.
#   * The six new files must be absent on the server before install.
#   * The backup directory must be outside the WordPress web root.
#   * Every payload hash is verified before and after writing.
#   * Only individually listed files are touched; no plugin directory is replaced.
#   * No network, SSH, database or wp-config access.
#
# Usage:
#   sh install.sh --web-root /path/to/staging --plugins /path/to/staging/wp-content/plugins \
#     --backup /path/outside/webroot/hmt-g15-<stamp> [--dry-run] [--yes]
set -eu

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY_PREFIX='[hmt-g15-install]'
say() { echo "$SAY_PREFIX $*"; }
err() { echo "$SAY_PREFIX ERROR: $*" >&2; }
usage() {
  cat <<'EOF'
Usage: sh install.sh --web-root DIR --plugins DIR --backup DIR [--dry-run] [--yes]

  --web-root DIR  WordPress web root (must contain wp-content/plugins).
  --plugins DIR   wp-content/plugins directory to update.
  --backup DIR    Backup directory OUTSIDE the web root.
  --dry-run       Run all hash and path checks, write nothing.
  --yes           Do not ask for interactive confirmation.

Required inputs: SHA256-BEFORE.txt, SHA256-AFTER.txt, NEW-FILES.txt and
files/install/plugins/ in this package.
EOF
}

if command -v sha256sum >/dev/null 2>&1; then HASH_IMPL=gnu; else HASH_IMPL=bsd; fi
sha() {
  if [ "$HASH_IMPL" = gnu ]; then sha256sum "$1" | awk '{print $1}';
  else shasum -a 256 "$1" | awk '{print $1}'; fi
}
canon() { (CDPATH= cd -- "$1" && pwd -P); }
canon_parent() {
  p=$1
  while [ ! -d "$p" ]; do p=$(dirname -- "$p"); done
  (CDPATH= cd -- "$p" && pwd -P)
}
safe_rel() {
  case "$1" in ''|/*|*'..'*) return 1 ;; esac
  return 0
}
manifest_rows() { awk 'NF>=2 {print $2}' "$1"; }

WEB_ROOT=''; PLUGINS=''; BACKUP=''; DRY_RUN=0; YES=0
while [ $# -gt 0 ]; do
  case "$1" in
    --web-root) [ $# -ge 2 ] || { err '--web-root needs a value'; exit 2; }; WEB_ROOT=$2; shift 2 ;;
    --plugins)  [ $# -ge 2 ] || { err '--plugins needs a value'; exit 2; };  PLUGINS=$2;  shift 2 ;;
    --backup)   [ $# -ge 2 ] || { err '--backup needs a value'; exit 2; };   BACKUP=$2;   shift 2 ;;
    --dry-run)  DRY_RUN=1; shift ;;
    --yes)      YES=1; shift ;;
    -h|--help)  usage; exit 0 ;;
    *) err "unknown argument: $1"; usage >&2; exit 2 ;;
  esac
done

[ -n "$WEB_ROOT" ] || { err '--web-root is required'; exit 2; }
[ -n "$PLUGINS" ] || { err '--plugins is required'; exit 2; }
[ -d "$WEB_ROOT" ] || { err "web root not found: $WEB_ROOT"; exit 2; }
[ -d "$PLUGINS" ] || { err "plugins directory not found: $PLUGINS"; exit 2; }

WEB_ROOT=$(canon "$WEB_ROOT")
PLUGINS=$(canon "$PLUGINS")
EXPECTED_PLUGINS="$WEB_ROOT/wp-content/plugins"
[ "$PLUGINS" = "$EXPECTED_PLUGINS" ] || {
  err "--plugins must resolve to $EXPECTED_PLUGINS (got $PLUGINS)"; exit 3;
}

# Never operate on the live hello my Türkiye production path.
case "$WEB_ROOT" in
  *'/hellomyturkiye.com/'*|*'/public_html/'*)
    case "$WEB_ROOT" in *staging*|*hmt-test*) : ;; *) err 'refusing a non-staging/live-looking web root'; exit 3 ;; esac ;;
esac

if [ -z "$BACKUP" ]; then
  BACKUP=$(dirname -- "$WEB_ROOT")/hmt-g15-backups/$(date -u +%Y%m%dT%H%M%SZ)
fi
[ ! -L "$BACKUP" ] || { err "backup path must not be a symlink: $BACKUP"; exit 4; }
BACKUP_PARENT=$(canon_parent "$BACKUP")
BACKUP=$(printf '%s/%s' "$BACKUP_PARENT" "$(basename -- "$BACKUP")")
case "$BACKUP/" in
  "$WEB_ROOT"/*) err "backup must be OUTSIDE the web root: $BACKUP"; exit 4 ;;
esac
[ "$BACKUP" = "$WEB_ROOT" ] && { err 'backup cannot equal the web root'; exit 4; }

BEFORE="$PKG_DIR/SHA256-BEFORE.txt"
AFTER="$PKG_DIR/SHA256-AFTER.txt"
NEW="$PKG_DIR/NEW-FILES.txt"
PAYLOAD="$PKG_DIR/files/install/plugins"
for f in "$BEFORE" "$AFTER" "$NEW"; do
  [ -f "$f" ] || { err "package manifest missing: $f"; exit 2; }
done
[ -d "$PAYLOAD" ] || { err "payload directory missing: $PAYLOAD"; exit 2; }

BEFORE_COUNT=$(manifest_rows "$BEFORE" | wc -l | tr -d ' ')
AFTER_COUNT=$(manifest_rows "$AFTER" | wc -l | tr -d ' ')
NEW_COUNT=$(grep -v '^[[:space:]]*$' "$NEW" | wc -l | tr -d ' ')
[ "$BEFORE_COUNT" = 31 ] || { err "SHA256-BEFORE.txt must list 31 files (got $BEFORE_COUNT)"; exit 2; }
[ "$AFTER_COUNT" = 37 ] || { err "SHA256-AFTER.txt must list 37 files (got $AFTER_COUNT)"; exit 2; }
[ "$NEW_COUNT" = 6 ] || { err "NEW-FILES.txt must list 6 files (got $NEW_COUNT)"; exit 2; }

BAD=$(mktemp); trap 'rm -f "$BAD"' EXIT; : > "$BAD"

# 1) Payload integrity: all 37 package files must match AFTER.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe package path: $rel" >> "$BAD"; continue; }
  src="$PAYLOAD/$rel"
  if [ ! -f "$src" ]; then echo "payload missing: $rel" >> "$BAD"; continue; fi
  got=$(sha "$src")
  [ "$got" = "$want" ] || echo "payload hash mismatch: $rel want=$want got=$got" >> "$BAD"
done < "$AFTER"

# 2) Server BEFORE state: 31 existing files must match exactly.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe before path: $rel" >> "$BAD"; continue; }
  dst="$PLUGINS/$rel"
  if [ ! -f "$dst" ]; then echo "server file missing: $rel" >> "$BAD"; continue; fi
  got=$(sha "$dst")
  [ "$got" = "$want" ] || echo "server BEFORE hash mismatch: $rel want=$want got=$got" >> "$BAD"
done < "$BEFORE"

# 3) The six added files must be absent on the server.
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  safe_rel "$rel" || { echo "unsafe new path: $rel" >> "$BAD"; continue; }
  if [ -e "$PLUGINS/$rel" ] || [ -L "$PLUGINS/$rel" ]; then
    echo "new file already exists: $rel" >> "$BAD"
  fi
done < "$NEW"

if [ -s "$BAD" ]; then
  err 'PREFLIGHT FAILED — nothing was written. Details:'
  sed 's/^/  - /' "$BAD" >&2
  exit 5
fi
say 'PREFLIGHT OK — 31 server BEFORE hashes match, 6 new paths are absent, payload is intact.'

if [ "$DRY_RUN" = 1 ]; then say 'DRY-RUN only; no backup and no file were written.'; exit 0; fi
if [ "$YES" != 1 ]; then
  printf "Type 'yes' to install 37 files on STAGING: "
  read -r answer
  [ "$answer" = yes ] || { echo 'aborted'; exit 1; }
fi

mkdir -p "$BACKUP" || { err "cannot create backup: $BACKUP"; exit 6; }
BACKUP=$(canon "$BACKUP")
case "$BACKUP/" in
  "$WEB_ROOT"/*) err "backup resolved inside the web root: $BACKUP"; exit 6 ;;
esac
cp "$BEFORE" "$BACKUP/SHA256-BEFORE.txt"
cp "$AFTER" "$BACKUP/SHA256-AFTER.txt"
cp "$NEW" "$BACKUP/NEW-FILES.txt"
{
  echo "created_utc=$(date -u +%Y-%m-%dT%H:%M:%SZ)"
  echo "web_root=$WEB_ROOT"
  echo "plugins=$PLUGINS"
  echo "package=$PKG_DIR"
} > "$BACKUP/BACKUP-META.txt"

# 4) Back up every existing targeted file BEFORE changing anything.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  rel=${entry#*  }
  mkdir -p "$BACKUP/files/rollback/plugins/$(dirname -- "$rel")"
  cp -p "$PLUGINS/$rel" "$BACKUP/files/rollback/plugins/$rel"
done < "$BEFORE"

# 5) Apply per file with temp+rename, then verify the installed hash.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  src="$PAYLOAD/$rel"; dst="$PLUGINS/$rel"
  mkdir -p "$(dirname -- "$dst")"
  tmp="$dst.hmt-g15-tmp.$$"
  cp "$src" "$tmp" && mv "$tmp" "$dst" || { err "write failed: $rel"; exit 7; }
  got=$(sha "$dst")
  [ "$got" = "$want" ] || {
    err "POST-WRITE verification failed: $rel want=$want got=$got"
    err 'AUTOMATIC ROLLBACK STARTING'
    sh "$PKG_DIR/rollback.sh" --web-root "$WEB_ROOT" --plugins "$PLUGINS" --backup "$BACKUP" --yes || true
    exit 7
  }
done < "$AFTER"

# 6) Final full verification of all 37 installed files.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  got=$(sha "$PLUGINS/$rel")
  [ "$got" = "$want" ] || { err "FINAL verification failed: $rel"; exit 8; }
done < "$AFTER"

say 'INSTALL OK — all 37 installed hashes match SHA256-AFTER.txt.'
say "Backup (outside web root): $BACKUP"
say "Rollback: sh $PKG_DIR/rollback.sh --web-root '$WEB_ROOT' --plugins '$PLUGINS' --backup '$BACKUP'"
