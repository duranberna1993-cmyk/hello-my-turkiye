#!/bin/sh
# HMT-G15 V6 incremental installer (3 files: 3 modified + 0 added).
# BEFORE state = the installed V5 candidate (commit fc35a24 plugin tree).
#
# Production paths are fixed:
#   web root     /home/hellomyt/public_html/hmt-test
#   live root    /home/hellomyt/public_html
#   backup root  /home/hellomyt/hmt-g15-backups   (outside public_html)
#
# Safety rules enforced by this script:
#   * The canonical web root must be exactly the staging root, never the live root.
#   * Symlinks that resolve outside the staging root are rejected.
#   * Every server-side BEFORE hash must match before ANY web-root write.
#   * NEW-FILES.txt is empty: this incremental package adds no files.
#   * All changed PHP payload files must pass PHP 8.3 syntax checks (no WP-CLI).
#   * Backups are created fresh under the backup root; existing backups are never overwritten.
#   * Every payload and backup hash is verified before writing.
#   * A write or hash failure triggers rollback from the verified backup. A failed
#     automatic rollback is reported and never hidden.
#   * No network, SSH, database, WP-CLI or wp-config access.
#
# Usage:
#   sh install.sh --web-root /home/hellomyt/public_html/hmt-test \
#     --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
#     --backup /home/hellomyt/hmt-g15-backups/<stamp> \
#     [--php-bin /usr/bin/php8.3] [--dry-run] [--yes]
set -eu

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY_PREFIX='[hmt-g15-install]'
KNOWN_LIVE_ROOT=/home/hellomyt/public_html
KNOWN_STAGING_ROOT=$KNOWN_LIVE_ROOT/hmt-test
KNOWN_BACKUP_ROOT=/home/hellomyt/hmt-g15-backups

say() { echo "$SAY_PREFIX $*"; }
err() { echo "$SAY_PREFIX ERROR: $*" >&2; }
usage() {
  cat <<'EOF'
Usage: sh install.sh --web-root DIR --plugins DIR [--backup DIR] [--php-bin PATH] [--dry-run] [--yes]

  --web-root DIR  Must resolve to /home/hellomyt/public_html/hmt-test.
  --plugins DIR   Must resolve to <web-root>/wp-content/plugins.
  --backup DIR    Must be a new path under /home/hellomyt/hmt-g15-backups.
                  Default: /home/hellomyt/hmt-g15-backups/<UTC-stamp>.
  --php-bin PATH  PHP 8.3 CLI (default: php). WP-CLI is not used.
  --dry-run       Run path, hash, payload and PHP syntax checks; write nothing.
  --yes           Do not ask for interactive confirmation.

Required package inputs: SHA256-BEFORE.txt, SHA256-AFTER.txt, NEW-FILES.txt,
files/install/plugins/ and files/rollback/plugins/.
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

WEB_ROOT=''; PLUGINS=''; BACKUP=''; PHP_BIN=${PHP_BIN:-php}; DRY_RUN=0; YES=0
while [ $# -gt 0 ]; do
  case "$1" in
    --web-root) [ $# -ge 2 ] || { err '--web-root needs a value'; exit 2; }; WEB_ROOT=$2; shift 2 ;;
    --plugins)  [ $# -ge 2 ] || { err '--plugins needs a value'; exit 2; };  PLUGINS=$2;  shift 2 ;;
    --backup)   [ $# -ge 2 ] || { err '--backup needs a value'; exit 2; };   BACKUP=$2;   shift 2 ;;
    --php-bin)  [ $# -ge 2 ] || { err '--php-bin needs a value'; exit 2; };  PHP_BIN=$2;  shift 2 ;;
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
[ -d "$WEB_ROOT" ] || { err "web root not found: $WEB_ROOT"; exit 2; }
[ -d "$PLUGINS" ] || { err "plugins directory not found: $PLUGINS"; exit 2; }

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

BACKUP_ROOT=$(canon_target "$EXPECTED_BACKUP_ROOT") || { err 'cannot resolve backup root'; exit 4; }
case "$BACKUP_ROOT/" in
  "$EXPECTED_LIVE_ROOT"/*) err "REFUSED: backup root is inside the live root: $BACKUP_ROOT"; exit 4 ;;
esac
if [ -z "$BACKUP" ]; then
  BACKUP=$EXPECTED_BACKUP_ROOT/$(date -u +%Y%m%dT%H%M%SZ)
fi
[ ! -L "$BACKUP" ] || { err "REFUSED: backup path is a symlink: $BACKUP"; exit 4; }
BACKUP=$(canon_target "$BACKUP") || { err 'cannot resolve backup path'; exit 4; }
case "$BACKUP/" in
  "$BACKUP_ROOT"/*) : ;;
  *) err "REFUSED: backup must be under $BACKUP_ROOT: $BACKUP"; exit 4 ;;
esac
[ "$BACKUP" != "$BACKUP_ROOT" ] || { err 'REFUSED: backup path equals backup root'; exit 4; }
case "$BACKUP/" in
  "$EXPECTED_LIVE_ROOT"/*) err "REFUSED: backup is inside the live root: $BACKUP"; exit 4 ;;
esac
{ [ ! -e "$BACKUP" ] && [ ! -L "$BACKUP" ]; } || { err "REFUSED: backup already exists: $BACKUP"; exit 4; }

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
[ "$BEFORE_COUNT" = 3 ] || { err "SHA256-BEFORE.txt must list 3 files (got $BEFORE_COUNT)"; exit 2; }
[ "$AFTER_COUNT" = 3 ] || { err "SHA256-AFTER.txt must list 3 files (got $AFTER_COUNT)"; exit 2; }
[ "$NEW_COUNT" = 0 ] || { err "NEW-FILES.txt must list 0 files (got $NEW_COUNT)"; exit 2; }

BAD=$(mktemp); trap 'rm -f "$BAD"' EXIT; : > "$BAD"

# 1) Payload integrity: all 3 package files must match AFTER.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe package path: $rel" >> "$BAD"; continue; }
  src="$PAYLOAD/$rel"
  if [ ! -f "$src" ] || [ -L "$src" ]; then echo "payload missing or symlink: $rel" >> "$BAD"; continue; fi
  got=$(sha "$src")
  [ "$got" = "$want" ] || echo "payload hash mismatch: $rel want=$want got=$got" >> "$BAD"
done < "$AFTER"

# 2) Server BEFORE state: 3 existing files must match exactly.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  safe_rel "$rel" || { echo "unsafe before path: $rel" >> "$BAD"; continue; }
  dst="$PLUGINS/$rel"
  if [ -L "$dst" ]; then echo "target is a symlink: $rel" >> "$BAD"; continue; fi
  if [ ! -f "$dst" ]; then echo "server file missing: $rel" >> "$BAD"; continue; fi
  parent=$(canon "$(dirname -- "$dst")") || { echo "target parent is not usable: $rel" >> "$BAD"; continue; }
  case "$parent/" in "$PLUGINS/"*) : ;; *) echo "target escapes plugins: $rel -> $parent" >> "$BAD";; esac
  got=$(sha "$dst")
  [ "$got" = "$want" ] || echo "server BEFORE hash mismatch: $rel want=$want got=$got" >> "$BAD"
done < "$BEFORE"

# 3) No added files (NEW-FILES.txt is empty); parent containment is still checked.
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  safe_rel "$rel" || { echo "unsafe new path: $rel" >> "$BAD"; continue; }
  dst="$PLUGINS/$rel"
  if [ -e "$dst" ] || [ -L "$dst" ]; then echo "new file already exists: $rel" >> "$BAD"; continue; fi
  parent=$(canon "$(dirname -- "$dst")" 2>/dev/null) || { echo "new path parent is not usable: $rel" >> "$BAD"; continue; }
  case "$parent/" in "$PLUGINS/"*) : ;; *) echo "new path escapes plugins: $rel -> $parent" >> "$BAD";; esac
done < "$NEW"

if [ -s "$BAD" ]; then
  err 'PREFLIGHT FAILED — nothing was written to the web root. Details:'
  sed 's/^/  - /' "$BAD" >&2
  exit 5
fi

# 4) PHP 8.3 syntax check for every changed/new PHP payload file.
[ -x "$PHP_BIN" ] || PHP_BIN=$(command -v "$PHP_BIN" 2>/dev/null || true)
[ -n "$PHP_BIN" ] && [ -x "$PHP_BIN" ] || { err "PHP 8.3 CLI not found: set --php-bin"; exit 5; }
PHP_VERSION=$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null) || {
  err "cannot run PHP version check with $PHP_BIN"; exit 5;
}
[ "$PHP_VERSION" = '8.3' ] || { err "REFUSED: PHP 8.3 required (got $PHP_VERSION from $PHP_BIN)"; exit 5; }
PHP_LINTED=0
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  rel=${entry#*  }
  case "$rel" in *.php) : ;; *) continue ;; esac
  src="$PAYLOAD/$rel"
  if ! LINT_OUT=$("$PHP_BIN" -l "$src" 2>&1); then
    err "PHP 8.3 syntax check failed: $rel"
    echo "$LINT_OUT" >&2
    exit 5
  fi
  PHP_LINTED=$((PHP_LINTED + 1))
done < "$AFTER"
say "PHP 8.3 syntax OK for $PHP_LINTED changed PHP files ($PHP_BIN)."
say 'PREFLIGHT OK — server BEFORE hashes, new-path absence, payload, symlinks and PHP syntax verified.'

if [ "$DRY_RUN" = 1 ]; then say 'DRY-RUN only; no backup and no web-root file were written.'; exit 0; fi
if [ "$YES" != 1 ]; then
  printf "Type 'yes' to install 3 files on STAGING: "
  read -r answer
  [ "$answer" = yes ] || { echo 'aborted'; exit 1; }
fi

# 5) Create a fresh backup directory; never overwrite an existing backup.
mkdir -p "$BACKUP_ROOT" || { err "cannot create backup root: $BACKUP_ROOT"; exit 6; }
BACKUP_ROOT=$(canon "$BACKUP_ROOT") || { err 'cannot canonicalize backup root'; exit 6; }
BACKUP_PARENT=$(dirname -- "$BACKUP")
mkdir -p "$BACKUP_PARENT" || { err "cannot create backup parent: $BACKUP_PARENT"; exit 6; }
BACKUP_PARENT=$(canon "$BACKUP_PARENT") || { err 'cannot canonicalize backup parent'; exit 6; }
case "$BACKUP_PARENT/" in
  "$BACKUP_ROOT"/*) : ;;
  *) err "REFUSED: backup parent escaped $BACKUP_ROOT: $BACKUP_PARENT"; exit 6 ;;
esac
BACKUP=$BACKUP_PARENT/$(basename -- "$BACKUP")
[ ! -e "$BACKUP" ] && [ ! -L "$BACKUP" ] || { err "REFUSED: backup already exists: $BACKUP"; exit 6; }
mkdir "$BACKUP" || { err "REFUSED: could not create a new backup: $BACKUP"; exit 6; }
BACKUP=$(canon "$BACKUP") || { err 'cannot canonicalize new backup'; exit 6; }
case "$BACKUP/" in
  "$BACKUP_ROOT"/*) : ;;
  *) err "REFUSED: backup resolved outside $BACKUP_ROOT: $BACKUP"; exit 6 ;;
esac
case "$BACKUP/" in
  "$EXPECTED_LIVE_ROOT"/*) err "REFUSED: backup resolved inside the live root: $BACKUP"; exit 6 ;;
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

# 6) Back up every existing targeted file, then verify the backup itself.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  rel=${entry#*  }
  mkdir -p "$BACKUP/files/rollback/plugins/$(dirname -- "$rel")"
  cp -p "$PLUGINS/$rel" "$BACKUP/files/rollback/plugins/$rel" || {
    err "backup copy failed: $rel"; exit 6;
  }
done < "$BEFORE"

while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  got=$(sha "$BACKUP/files/rollback/plugins/$rel")
  [ "$got" = "$want" ] || { err "BACKUP VERIFICATION FAILED: $rel want=$want got=$got"; exit 6; }
done < "$BEFORE"
say "Verified backup (outside live root): $BACKUP"

APPLIED=0
AUTO_ROLLBACK_ATTEMPTED=0
die_install() {
  exit_code=$1
  message=$2
  err "$message"
  if [ "$APPLIED" -eq 0 ]; then
    err "No web-root file was written. Backup retained at: $BACKUP"
    exit "$exit_code"
  fi
  if [ "$AUTO_ROLLBACK_ATTEMPTED" -eq 1 ]; then
    err "AUTOMATIC ROLLBACK ALREADY ATTEMPTED; refusing a second attempt."
    exit 9
  fi
  AUTO_ROLLBACK_ATTEMPTED=1
  err 'AUTOMATIC ROLLBACK STARTING from the verified backup.'
  set +e
  sh "$PKG_DIR/rollback.sh" --web-root "$WEB_ROOT" --plugins "$PLUGINS" --backup "$BACKUP" --yes
  rollback_rc=$?
  set -e
  if [ "$rollback_rc" -ne 0 ]; then
    err "AUTOMATIC ROLLBACK FAILED (exit $rollback_rc). INSTALLATION IS INCOMPLETE."
    err "Do NOT re-run install. Preserve this backup and restore manually: $BACKUP"
    exit 9
  fi
  err 'AUTOMATIC ROLLBACK OK — original BEFORE hashes restored (no additions to remove).'
  exit "$exit_code"
}

# 7) Apply per file with temp+rename, verify each, and fail closed.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  src="$PAYLOAD/$rel"; dst="$PLUGINS/$rel"
  tmp="$dst.hmt-g15-tmp.$$"
  mkdir -p "$(dirname -- "$dst")" || die_install 7 "cannot create target directory: $rel"
  if ! cp "$src" "$tmp"; then rm -f "$tmp"; die_install 7 "write failed: $rel"; fi
  if ! mv "$tmp" "$dst"; then rm -f "$tmp"; die_install 7 "rename failed: $rel"; fi
  APPLIED=$((APPLIED + 1))
  got=$(sha "$dst") || die_install 7 "cannot hash installed file: $rel"
  [ "$got" = "$want" ] || die_install 7 "POST-WRITE verification failed: $rel want=$want got=$got"
  if [ "$TEST_MODE" = 1 ] && [ "${HMT_G15_TEST_FAIL_AFTER:-x}" = "$APPLIED" ]; then
    die_install 7 "TEST failure injected after $APPLIED installed files."
  fi
done < "$AFTER"

# 8) Final full verification of all 3 installed files.
while IFS= read -r entry; do
  [ -n "$entry" ] || continue
  want=${entry%% *}
  rel=${entry#*  }
  got=$(sha "$PLUGINS/$rel") || die_install 8 "cannot hash final file: $rel"
  [ "$got" = "$want" ] || die_install 8 "FINAL verification failed: $rel want=$want got=$got"
done < "$AFTER"

say 'INSTALL OK — all 3 installed hashes match SHA256-AFTER.txt.'
say "Backup (outside web root): $BACKUP"
say "Rollback: sh $PKG_DIR/rollback.sh --web-root '$WEB_ROOT' --plugins '$PLUGINS' --backup '$BACKUP'"
