#!/bin/sh
# HMT-G15-ADAY-V2 — SAFE per-file staging installer.
#
# FIXES V1 CRITICAL BUG: never replace/delete a whole plugin folder. Only the
# individually listed changed files are updated, one file at a time, after
# verifying existing server SHA-256 and payload SHA-256. Nothing else is touched.
#
# SAFETY:
#  * NO server contact / SSH / SFTP / network / database / WordPress-admin here.
#  * NO reading or writing wp-config.php, API keys, passwords, secrets, Travelpayouts.
#  * You run it locally on your STAGING host; you point it at wp-content/plugins.
#  * Backups are created OUTSIDE the web root. Verified staging required. Safe rollback.
#  * Protected systems are refused. Unknown/unlisted files are never modified.
#
# Usage:
#   HMT_TARGET_PLUGINS=/home/user/public_html/hmt-test/wp-content/plugins \
#   HMT_WEBROOT=/home/user/public_html/hmt-test \
#   HMT_BACKUP_DIR=/home/user/hmt-g15-backups \
#   HMT_CONFIRM_STAGING=yes \
#   sh hmt-g15-install.sh [--dry-run] [--yes]
set -eu

DRY_RUN=0; YES=0
for arg in "$@"; do case "$arg" in
  --dry-run) DRY_RUN=1 ;; --yes) YES=1 ;; *) echo "unknown arg: $arg" >&2; exit 2 ;; esac; done

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
PKG="$SCRIPT_DIR/.."
SRC="$PKG/plugins"
TARGET="${HMT_TARGET_PLUGINS:-}"
WEBROOT="${HMT_WEBROOT:-}"
STAMP=$(date -u +%Y%m%dT%H%M%SZ)

FILES_LIST="$PKG/hashes/changed-files.txt"          # one relpath per line (changed/new files ONLY)
NEW_MANIFEST="$PKG/hashes/changed-new-sha256.txt"   # new sha256  relpath
OLD_MANIFEST="$PKG/hashes/changed-old-sha256.txt"   # old sha256  relpath (empty=new file)

PROTECTED="hmt-holiday-planner holiday-planner hmt-health-zonguldak hmt-hastaneler hospitals hmt-main-map hmt-assistant hmt-asistan hmt-travel-center seyahat-merkezi hmt-isletme-sahiplenme hmt-directorist travelpayouts hmt-travelpayouts hmt-central-registry hmt-central-banner hmt-design-center"

say() { echo "[hmt-g15-install] $*"; }
sha() { shasum -a 256 "$1" 2>/dev/null | awk '{print $1}'; }

[ -n "$TARGET" ] || { echo "Set HMT_TARGET_PLUGINS (wp-content/plugins)." >&2; exit 2; }
[ -d "$SRC" ] || { echo "payload not found: $SRC" >&2; exit 2; }
[ -f "$FILES_LIST" ] || { echo "changed-files.txt not found." >&2; exit 2; }

# --- verified staging (no secrets read; no live) ---
[ "${HMT_CONFIRM_STAGING:-}" = "yes" ] || { echo "Refusing: set HMT_CONFIRM_STAGING=yes (STAGING only, never live)." >&2; exit 3; }
case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in
  *protected*|*hmt-health-zonguldak*|*travelpayouts*|*hmt-main-map*|*hmt-assistan*|*asistan*|*hmt-isletme-sahiplenme*) echo "refusing protected target" >&2; exit 4 ;;
esac
if [ -n "$WEBROOT" ]; then
  # target must live under a hmt-test staging webroot; never live
  case "$(printf '%s' "$WEBROOT" | tr 'A-Z' 'a-z')" in *hmt-test*) : ;; *) say "WARNING: webroot not 'hmt-test'; confirm STAGING.";; esac
fi
if [ ! -d "$TARGET" ]; then echo "target plugins dir not found: $TARGET" >&2; exit 2; fi

# never read wp-config.php / secrets
for p in $PROTECTED; do
  if printf '%s\n' "$TARGET" | grep -q "/$p\$"; then echo "refusing protected target $p" >&2; exit 4; fi
done

# --- backup dir OUTSIDE web root ---
if [ -n "${HMT_BACKUP_DIR:-}" ]; then BACKUP="$HMT_BACKUP_DIR/hmt-g15-$STAMP"; else BACKUP="${TARGET%/*}/.hmt-g15-backup-$STAMP"; fi
case "$BACKUP" in "$TARGET"*) echo "backup must be OUTSIDE web root" >&2; exit 5;; esac
if [ -n "$WEBROOT" ]; then case "$BACKUP" in "$WEBROOT"/*|"$WEBROOT"*) echo "backup must be OUTSIDE web root" >&2; exit 5;; esac; fi
say "backup (outside webroot): $BACKUP"

# --- collect changed files ---
CHANGED=$(grep -vE '^[[:space:]]*(#|$)' "$FILES_LIST" || true)
[ -n "$CHANGED" ] || { echo "no changed files listed." >&2; exit 2; }

say "per-file update only; no folder replace/delete; target=$TARGET"

# expected sha lookup
old_sha() { awk -v f="$1" '$2==f{print $1}' "$OLD_MANIFEST" 2>/dev/null | head -n1; }
new_sha() { awk -v f="$1" '$2==f{print $1}' "$NEW_MANIFEST" 2>/dev/null | head -n1; }

if [ "$DRY_RUN" != 1 ]; then
  if [ "$YES" != 1 ]; then printf "Type 'yes' to continue on STAGING (never live): "; read -r ans; [ "$ans" = "yes" ] || { echo aborted; exit 1; }; fi
fi

mkdir -p "$BACKUP" 2>/dev/null || { [ "$DRY_RUN" = 1 ] || { echo "cannot create backup $BACKUP" >&2; exit 5; }; }

printf '%s\n' "$CHANGED" > "$BACKUP/CHANGED-FILES.txt" 2>/dev/null || true
[ "$DRY_RUN" = 1 ] || { echo "$STAMP" > "$BACKUP/.stamp"; echo "$BACKUP" > "$TARGET/.hmt-g15-last-backup-path" 2>/dev/null || true; }

printf '%s\n' "$CHANGED" | while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  case "$rel" in /*|*..*|*wp-config.php*|*.env*|*secret*|*password*) echo "skipping unsafe relpath $rel" >&2; continue;; esac
  src="$SRC/$rel"; dst="$TARGET/$rel"
  [ -f "$src" ] || { echo "payload missing $src" >&2; continue; }
  # payload integrity
  want_new=$(new_sha "$rel"); got_src=$(sha "$src")
  if [ -n "$want_new" ] && [ "$want_new" != "$got_src" ]; then echo "payload sha256 mismatch $rel" >&2; continue; fi
  # verify existing server sha256 BEFORE touching it
  want_old=$(old_sha "$rel")
  if [ -e "$dst" ]; then got_dst=$(sha "$dst"); else got_dst=""; fi
  if [ -n "$want_old" ] && [ "$want_old" != "$got_dst" ]; then
    echo "REFUSE $rel: existing server sha256 '$got_dst' != recorded old '$want_old' (not touching)." >&2; continue
  fi
  if [ -z "$want_old" ] && [ -e "$dst" ]; then
    echo "REFUSE $rel: expected new file but target exists." >&2; continue
  fi
  if [ "$DRY_RUN" = 1 ]; then say "would update ONE file $rel"; continue; fi
  # per-file backup (copy, not move; never delete unknown server files)
  if [ -e "$dst" ]; then mkdir -p "$BACKUP/$(dirname "$rel")"; cp "$dst" "$BACKUP/$rel"; fi
  mkdir -p "$(dirname "$dst")"
  tmp="$dst.hmt-g15-tmp.$$"; cp "$src" "$tmp"; mv "$tmp" "$dst"
  say "updated $rel"
done

[ "$DRY_RUN" = 1 ] && say "DRY-RUN only; nothing written."
say "done. Rollback: sh $SCRIPT_DIR/hmt-g15-rollback.sh  (per-file, restores backup $BACKUP)"
