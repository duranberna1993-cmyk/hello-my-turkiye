#!/bin/sh
# HMT-G15 V5 safe rollback for the 37-file candidate diff.
#
# Restores the 31 modified files from the backup created by install.sh and
# removes the 6 files that install.sh added (only after verifying the installed
# hash). Every backup and server hash is checked before any write.
#
# Usage:
#   sh rollback.sh --web-root DIR --plugins DIR --backup DIR [--dry-run] [--yes]
set -eu

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY_PREFIX='[hmt-g15-rollback]'
say() { echo "$SAY_PREFIX $*"; }
err() { echo "$SAY_PREFIX ERROR: $*" >&2; }
usage() {
  cat <<'EOF'
Usage: sh rollback.sh --web-root DIR --plugins DIR --backup DIR [--dry-run] [--yes]

  --web-root DIR  WordPress web root used by install.sh.
  --plugins DIR   wp-content/plugins directory to restore.
  --backup DIR    Backup directory created by install.sh (outside the web root).
  --dry-run       Run all checks, write nothing.
  --yes           Do not ask for interactive confirmation.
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

[ -n "$WEB_ROOT" ] || { err '--web-root is required'; exit 2; }
[ -n "$PLUGINS" ] || { err '--plugins is required'; exit 2; }
[ -n "$BACKUP" ] || { err '--backup is required'; exit 2; }
[ -d "$WEB_ROOT" ] || { err "web root not found: $WEB_ROOT"; exit 2; }
[ -d "$PLUGINS" ] || { err "plugins directory not found: $PLUGINS"; exit 2; }
[ -d "$BACKUP" ] || { err "backup directory not found: $BACKUP"; exit 2; }

WEB_ROOT=$(canon "$WEB_ROOT")
PLUGINS=$(canon "$PLUGINS")
BACKUP=$(canon "$BACKUP")
EXPECTED_PLUGINS="$WEB_ROOT/wp-content/plugins"
[ "$PLUGINS" = "$EXPECTED_PLUGINS" ] || {
  err "--plugins must resolve to $EXPECTED_PLUGINS (got $PLUGINS)"; exit 3;
}
case "$BACKUP/" in
  "$WEB_ROOT"/*) err "backup must be OUTSIDE the web root: $BACKUP"; exit 4 ;;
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
[ "$BEFORE_COUNT" = 31 ] || { err "SHA256-BEFORE.txt must list 31 files (got $BEFORE_COUNT)"; exit 2; }
[ "$AFTER_COUNT" = 37 ] || { err "SHA256-AFTER.txt must list 37 files (got $AFTER_COUNT)"; exit 2; }
[ "$NEW_COUNT" = 6 ] || { err "NEW-FILES.txt must list 6 files (got $NEW_COUNT)"; exit 2; }

BAD=$(mktemp); trap 'rm -f "$BAD"' EXIT; : > "$BAD"

# 1) Backup integrity: 31 original copies must match BEFORE.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe backup path: $rel" >> "$BAD"; continue; }
  src="$RESTORE/$rel"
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
  if [ ! -f "$dst" ]; then echo "server file missing: $rel" >> "$BAD"; continue; fi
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
  if [ -e "$dst" ] || [ -L "$dst" ]; then
    want=$(awk -v f="$rel" '$2==f {print $1; exit}' "$AFTER")
    [ -n "$want" ] || { echo "no AFTER hash for new file $rel" >> "$BAD"; continue; }
    got=$(sha "$dst")
    [ "$got" = "$want" ] || echo "added file was modified since install: $rel got=$got" >> "$BAD"
  fi
done < "$NEW"

if [ -s "$BAD" ]; then
  err 'ROLLBACK PREFLIGHT FAILED — nothing was written. Details:'
  sed 's/^/  - /' "$BAD" >&2
  exit 5
fi
say 'PREFLIGHT OK — backup hashes and server state verified.'

if [ "$DRY_RUN" = 1 ]; then say 'DRY-RUN only; no file was written or removed.'; exit 0; fi
if [ "$YES" != 1 ]; then
  printf "Type 'yes' to roll back 37 files on STAGING: "
  read -r answer
  [ "$answer" = yes ] || { echo 'aborted'; exit 1; }
fi

# Restore the 31 modified files from the external backup.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  rel=${entry#*  }
  src="$RESTORE/$rel"; dst="$PLUGINS/$rel"
  mkdir -p "$(dirname -- "$dst")"
  tmp="$dst.hmt-g15-rb.$$"
  cp "$src" "$tmp" && mv "$tmp" "$dst" || { err "restore failed: $rel"; exit 7; }
done < "$BEFORE"

# Remove only the six files that this package added.
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  dst="$PLUGINS/$rel"
  if [ -e "$dst" ] || [ -L "$dst" ]; then
    rm -f -- "$dst" || { err "could not remove added file: $rel"; exit 8; }
  fi
done < "$NEW"

# Final verification: original 31 hashes restored, 6 additions absent.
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

say 'ROLLBACK OK — 31 original files restored with matching hashes; 6 added files removed.'
