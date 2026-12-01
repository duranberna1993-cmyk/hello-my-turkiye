#!/bin/sh
# HMT-G15 V7 safe rollback for the 5-file incremental diff.
#
# Restores the 5 modified files from a verified backup created by install.sh.
# This package adds no files, so nothing is removed. Every backup and server hash
# is checked before any write; symlinks escaping the staging tree are rejected.
#
# Production paths are fixed:
#   web root     /home/hellomyt/public_html/hmt-test
#   live root    /home/hellomyt/public_html
#   backup root  /home/hellomyt/hmt-g15-backups
#
# Usage:
#   sh rollback.sh --web-root /home/hellomyt/public_html/hmt-test \
#     --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
#     --backup /home/hellomyt/hmt-g15-backups/<stamp> [--dry-run] [--yes]
set -eu

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY_PREFIX='[hmt-g15-rollback]'
KNOWN_LIVE_ROOT=/home/hellomyt/public_html
KNOWN_STAGING_ROOT=$KNOWN_LIVE_ROOT/hmt-test
KNOWN_BACKUP_ROOT=/home/hellomyt/hmt-g15-backups

say() { echo "$SAY_PREFIX $*"; }
err() { echo "$SAY_PREFIX ERROR: $*" >&2; }
usage() {
  cat <<'EOF'
Usage: sh rollback.sh --web-root DIR --plugins DIR --backup DIR [--dry-run] [--yes]

  --web-root DIR  Must resolve to /home/hellomyt/public_html/hmt-test.
  --plugins DIR   Must resolve to <web-root>/wp-content/plugins.
  --backup DIR    Existing backup under /home/hellomyt/hmt-g15-backups.
  --dry-run       Run all checks; write nothing.
  --yes           Do not ask for interactive confirmation.
EOF
}

if command -v sha256sum >/dev/null 2>&1; then HASH_IMPL=gnu; else HASH_IMPL=bsd; fi
sha() {
  if [ "$HASH_IMPL" = gnu ]; then sha256sum "$1" | awk '{print $1}';
  else shasum -a 256 "$1" | awk '{print $1}'; fi
}
canon() { (CDPATH= cd -- "$1" && pwd -P); }
canon_target() {
  p=$1
  case "$p" in /*) : ;; *) p=$(pwd -P)/$p ;; esac
  suffix=''
  while [ ! -e "$p" ] && [ ! -L "$p" ]; do
    [ "$p" != / ] || break
    suffix="/$(basename -- "$p")$suffix"
    p=$(dirname -- "$p")
  done
  [ -e "$p" ] || [ -L "$p" ] || return 1
  base=$(canon "$p") || return 1
  printf '%s%s\n' "$base" "$suffix"
}
safe_rel() {
  case "$1" in ''|/*|*'..'*) return 1 ;; esac
  return 0
}
manifest_rows() { awk 'NF>=2 {print $2}' "$1"; }
meta_value() { awk -F= -v k="$1" '$1==k {sub(/^[^=]*=/, ""); print; exit}' "$2"; }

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

TEST_MODE=0
EXPECTED_LIVE_ROOT=$KNOWN_LIVE_ROOT
EXPECTED_STAGING_ROOT=$KNOWN_STAGING_ROOT
EXPECTED_BACKUP_ROOT=$KNOWN_BACKUP_ROOT
if [ "${HMT_G15_TEST_MODE:-0}" = 1 ]; then
  [ -n "${HMT_G15_TEST_ROOT:-}" ] || { err 'HMT_G15_TEST_ROOT is required in test mode'; exit 2; }
  TEST_ROOT=$(canon "$HMT_G15_TEST_ROOT") || { err 'test root is not usable'; exit 2; }
  case "$TEST_ROOT" in
    /tmp/*|/private/tmp/*) : ;;
    *) err "test root must be under /tmp: $TEST_ROOT"; exit 3 ;;
  esac
  EXPECTED_LIVE_ROOT=$TEST_ROOT/public_html
  EXPECTED_STAGING_ROOT=$EXPECTED_LIVE_ROOT/hmt-test
  EXPECTED_BACKUP_ROOT=$TEST_ROOT/hmt-g15-backups
  TEST_MODE=1
  say "TEST MODE roots: live=$EXPECTED_LIVE_ROOT staging=$EXPECTED_STAGING_ROOT backup=$EXPECTED_BACKUP_ROOT"
fi

[ -n "$WEB_ROOT" ] || { err '--web-root is required'; exit 2; }
[ -n "$PLUGINS" ] || { err '--plugins is required'; exit 2; }
[ -n "$BACKUP" ] || { err '--backup is required'; exit 2; }
[ -d "$WEB_ROOT" ] || { err "web root not found: $WEB_ROOT"; exit 2; }
[ -d "$PLUGINS" ] || { err "plugins directory not found: $PLUGINS"; exit 2; }
[ -d "$BACKUP" ] || { err "backup directory not found: $BACKUP"; exit 2; }

WEB_ROOT=$(canon "$WEB_ROOT") || { err 'cannot canonicalize web root'; exit 3; }
[ "$WEB_ROOT" = "$EXPECTED_LIVE_ROOT" ] && { err "REFUSED: live root is not a staging root: $WEB_ROOT"; exit 3; }
case "$WEB_ROOT/" in
  "$EXPECTED_LIVE_ROOT"/*) : ;;
  *) err "REFUSED: web root is outside $EXPECTED_LIVE_ROOT: $WEB_ROOT"; exit 3 ;;
esac
[ "$WEB_ROOT" = "$EXPECTED_STAGING_ROOT" ] || {
  err "REFUSED: web root must resolve exactly to $EXPECTED_STAGING_ROOT (got $WEB_ROOT)"; exit 3;
}

PLUGINS=$(canon "$PLUGINS") || { err 'cannot canonicalize plugins directory'; exit 3; }
[ "$PLUGINS" = "$WEB_ROOT/wp-content/plugins" ] || {
  err "REFUSED: plugins must resolve exactly to $WEB_ROOT/wp-content/plugins (got $PLUGINS)"; exit 3;
}

BACKUP_ROOT=$(canon "$EXPECTED_BACKUP_ROOT") || { err "backup root not found: $EXPECTED_BACKUP_ROOT"; exit 4; }
case "$BACKUP_ROOT/" in
  "$EXPECTED_LIVE_ROOT"/*) err "REFUSED: backup root is inside the live root: $BACKUP_ROOT"; exit 4 ;;
esac
[ ! -L "$BACKUP" ] || { err "REFUSED: backup path is a symlink: $BACKUP"; exit 4; }
BACKUP=$(canon "$BACKUP") || { err 'cannot canonicalize backup path'; exit 4; }
case "$BACKUP/" in
  "$BACKUP_ROOT"/*) : ;;
  *) err "REFUSED: backup must be under $BACKUP_ROOT: $BACKUP"; exit 4 ;;
esac
[ "$BACKUP" != "$BACKUP_ROOT" ] || { err 'REFUSED: backup path equals backup root'; exit 4; }
case "$BACKUP/" in
  "$EXPECTED_LIVE_ROOT"/*) err "REFUSED: backup is inside the live root: $BACKUP"; exit 4 ;;
esac

META="$BACKUP/BACKUP-META.txt"
[ -f "$META" ] || { err "BACKUP-META.txt missing in $BACKUP"; exit 2; }
[ "$(meta_value web_root "$META")" = "$WEB_ROOT" ] || { err 'backup belongs to a different web root'; exit 4; }
[ "$(meta_value plugins "$META")" = "$PLUGINS" ] || { err 'backup belongs to a different plugins directory'; exit 4; }

BEFORE="$BACKUP/SHA256-BEFORE.txt"
AFTER="$BACKUP/SHA256-AFTER.txt"
NEW="$BACKUP/NEW-FILES.txt"
RESTORE="$BACKUP/files/rollback/plugins"
for f in "$BEFORE" "$AFTER" "$NEW"; do
  [ -f "$f" ] || { err "backup manifest missing: $f"; exit 2; }
done
[ -d "$RESTORE" ] || { err "backup payload missing: $RESTORE"; exit 2; }

BEFORE_COUNT=$(manifest_rows "$BEFORE" | wc -l | tr -d ' ')
AFTER_COUNT=$(manifest_rows "$AFTER" | wc -l | tr -d ' ')
NEW_COUNT=$(grep -v '^[[:space:]]*$' "$NEW" | wc -l | tr -d ' ')
[ "$BEFORE_COUNT" = 5 ] || { err "SHA256-BEFORE.txt must list 5 files (got $BEFORE_COUNT)"; exit 2; }
[ "$AFTER_COUNT" = 5 ] || { err "SHA256-AFTER.txt must list 5 files (got $AFTER_COUNT)"; exit 2; }
[ "$NEW_COUNT" = 0 ] || { err "NEW-FILES.txt must list 0 files (got $NEW_COUNT)"; exit 2; }

BAD=$(mktemp); trap 'rm -f "$BAD"' EXIT; : > "$BAD"

# 1) Backup integrity: 5 original copies must match BEFORE, without symlinks.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe backup path: $rel" >> "$BAD"; continue; }
  src="$RESTORE/$rel"
  if [ -L "$src" ]; then echo "backup file is a symlink: $rel" >> "$BAD"; continue; fi
  if [ ! -f "$src" ]; then echo "backup file missing: $rel" >> "$BAD"; continue; fi
  got=$(sha "$src")
  [ "$got" = "$want" ] || echo "backup hash mismatch: $rel want=$want got=$got" >> "$BAD"
done < "$BEFORE"

# 2) Server state must be either installed (AFTER) or already rolled back (BEFORE).
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  old=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe target path: $rel" >> "$BAD"; continue; }
  new=$(awk -v f="$rel" '$2==f {print $1; exit}' "$AFTER")
  [ -n "$new" ] || { echo "no AFTER hash for $rel" >> "$BAD"; continue; }
  dst="$PLUGINS/$rel"
  if [ -L "$dst" ]; then echo "target is a symlink: $rel" >> "$BAD"; continue; fi
  if [ ! -f "$dst" ]; then echo "server file missing: $rel" >> "$BAD"; continue; fi
  parent=$(canon "$(dirname -- "$dst")") || { echo "target parent is not usable: $rel" >> "$BAD"; continue; }
  case "$parent/" in "$PLUGINS/"*) : ;; *) echo "target escapes plugins: $rel -> $parent" >> "$BAD";; esac
  got=$(sha "$dst")
  if [ "$got" != "$old" ] && [ "$got" != "$new" ]; then
    echo "server hash is neither BEFORE nor AFTER: $rel got=$got" >> "$BAD"
  fi
done < "$BEFORE"

# 3) Added files: absent, or present with the exact installed AFTER hash.
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  safe_rel "$rel" || { echo "unsafe new path: $rel" >> "$BAD"; continue; }
  dst="$PLUGINS/$rel"
  if [ -L "$dst" ]; then echo "added path is a symlink: $rel" >> "$BAD"; continue; fi
  if [ -e "$dst" ]; then
    want=$(awk -v f="$rel" '$2==f {print $1; exit}' "$AFTER")
    [ -n "$want" ] || { echo "no AFTER hash for new file $rel" >> "$BAD"; continue; }
    parent=$(canon "$(dirname -- "$dst")") || { echo "added parent is not usable: $rel" >> "$BAD"; continue; }
    case "$parent/" in "$PLUGINS/"*) : ;; *) echo "added path escapes plugins: $rel -> $parent" >> "$BAD";; esac
    got=$(sha "$dst")
    [ "$got" = "$want" ] || echo "added file was modified since install: $rel got=$got" >> "$BAD"
  fi
done < "$NEW"

if [ -s "$BAD" ]; then
  err 'ROLLBACK PREFLIGHT FAILED — nothing was written. Details:'
  sed 's/^/  - /' "$BAD" >&2
  exit 5
fi
say 'PREFLIGHT OK — backup hashes, exact paths, symlink containment and server state verified.'

if [ "$DRY_RUN" = 1 ]; then say 'DRY-RUN only; no file was written or removed.'; exit 0; fi
if [ "$YES" != 1 ]; then
  printf "Type 'yes' to roll back 5 files on STAGING: "
  read -r answer
  [ "$answer" = yes ] || { echo 'aborted'; exit 1; }
fi

# Restore the 5 modified files from the verified external backup.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  rel=${entry#*  }
  src="$RESTORE/$rel"; dst="$PLUGINS/$rel"
  mkdir -p "$(dirname -- "$dst")" || { err "cannot create restore directory: $rel"; exit 7; }
  tmp="$dst.hmt-g15-rb.$$"
  cp "$src" "$tmp" && mv "$tmp" "$dst" || { rm -f "$tmp"; err "restore failed: $rel"; exit 7; }
done < "$BEFORE"

# NEW-FILES.txt is empty; this package added nothing, so nothing is removed.
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  dst="$PLUGINS/$rel"
  if [ -e "$dst" ] || [ -L "$dst" ]; then
    rm -f -- "$dst" || { err "could not remove added file: $rel"; exit 8; }
  fi
done < "$NEW"

# Final verification: original 5 hashes restored, no additions present.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  got=$(sha "$PLUGINS/$rel")
  [ "$got" = "$want" ] || { err "FINAL rollback verification failed: $rel"; exit 9; }
done < "$BEFORE"
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  if [ -e "$PLUGINS/$rel" ] || [ -L "$PLUGINS/$rel" ]; then
    err "added file still present after rollback: $rel"; exit 9
  fi
done < "$NEW"

say 'ROLLBACK OK — 5 original files restored with matching hashes; no added files.'
