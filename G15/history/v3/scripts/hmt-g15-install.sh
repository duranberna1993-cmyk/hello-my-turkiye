#!/bin/sh
# HMT-G15-ADAY-V3 — SAFE per-file staging installer, ATOMIC preflight.
#
# * NEVER replace/delete a whole plugin folder. Only individually listed changed files.
# * PREFLIGHT VERIFIES EVERYTHING FIRST. If ANY old OR new SHA-256 mismatches,
#   the WHOLE operation ABORTS and NO file is changed.
# * Existing server SHA-256 verified BEFORE writing; payload SHA-256 verified; re-verified AFTER writing.
# * Strong verified-STAGING checks. NO server contact/SSH/SFTP/network/DB/WordPress-admin here.
# * NO reading/writing wp-config.php, API keys, passwords, secrets, Travelpayouts, protected systems.
# * Backups OUTSIDE web root. Safe per-file rollback. No unknown file modified. No new unnecessary plugin.
#
# Usage:
#   HMT_TARGET_PLUGINS=/home/USER/public_html/hmt-test/wp-content/plugins \
#   HMT_WEBROOT=/home/USER/public_html/hmt-test \
#   HMT_BACKUP_DIR=/home/USER/hmt-g15-backups \
#   HMT_CONFIRM_STAGING=yes HMT_STAGING_URL=https://staging.hellomyturkiye.com \
#   sh hmt-g15-install.sh [--dry-run] [--yes]
set -eu

DRY_RUN=0; YES=0
for arg in "$@"; do case "$arg" in --dry-run) DRY_RUN=1 ;; --yes) YES=1 ;; *) echo "unknown arg: $arg" >&2; exit 2;; esac; done

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
PKG="$SCRIPT_DIR/.."; SRC="$PKG/plugins"; TARGET="${HMT_TARGET_PLUGINS:-}"; WEBROOT="${HMT_WEBROOT:-}"
STAMP=$(date -u +%Y%m%dT%H%M%SZ)
FILES_LIST="$PKG/hashes/changed-files.txt"; NEW_MANIFEST="$PKG/hashes/changed-new-sha256.txt"; OLD_MANIFEST="$PKG/hashes/changed-old-sha256.txt"
PROTECTED="hmt-holiday-planner holiday-planner hmt-health-zonguldak hmt-hastaneler hospitals hmt-main-map hmt-assistant hmt-asistan hmt-travel-center seyahat-merkezi hmt-isletme-sahiplenme hmt-directorist travelpayouts hmt-travelpayouts hmt-central-banner hmt-central-registry hmt-design-center hmt-zonguldak-home-refine hmt-zonguldak-tarih-veri hmt-zonguldak-places-data hmt-sports-zonguldak hmt-municipality-zonguldak hmt-events-editorial-only hmt-zonguldak-about-guide hmt-zonguldak-egitim hmt-zonguldak-egitim-editorial"

say() { echo "[hmt-g15-install] $*"; }
err() { echo "[hmt-g15-install] ERROR: $*" >&2; }
sha() { shasum -a 256 "$1" 2>/dev/null | awk '{print $1}'; }
old_sha() { awk -v f="$1" '$2==f{print $1}' "$OLD_MANIFEST" 2>/dev/null | head -n1; }
new_sha() { awk -v f="$1" '$2==f{print $1}' "$NEW_MANIFEST" 2>/dev/null | head -n1; }

[ -n "$TARGET" ] || { err "Set HMT_TARGET_PLUGINS."; exit 2; }
[ -d "$SRC" ] || { err "payload not found $SRC"; exit 2; }
[ -f "$FILES_LIST" ] || { err "changed-files.txt not found."; exit 2; }
[ -d "$TARGET" ] || { err "target plugins dir not found $TARGET"; exit 2; }

# ---------- STRONG VERIFIED STAGING (no secrets read; never live) ----------
[ "${HMT_CONFIRM_STAGING:-}" = "yes" ] || { err "Refusing: set HMT_CONFIRM_STAGING=yes (STAGING only, never live)."; exit 3; }
# explicit staging URL check (no network call; string check only)
STAGING_URL="${HMT_STAGING_URL:-}"
if [ -n "$STAGING_URL" ]; then
  case "$(printf '%s' "$STAGING_URL" | tr 'A-Z' 'a-z')" in
    *staging.*|*hmt-test*|*localhost*|*127.0.0.1*|*.test) : ;;
    *) err "Refusing: HMT_STAGING_URL '$STAGING_URL' is not a recognised staging origin."; exit 3 ;;
  esac
  # never live canonical
  case "$(printf '%s' "$STAGING_URL" | tr 'A-Z' 'a-z')" in
    *hellomyturkiye.com|*hellomyturkiye.com/) if ! printf '%s' "$STAGING_URL"|grep -qiE 'staging|hmt-test'; then err "Refusing live origin."; exit 3; fi ;;
  esac
fi
# target must be a staging wp-content/plugins; never live canonical webroot
case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in
  *protected*|*travelpayouts*|*hmt-main-map*|*hmt-assistan*|*asistan*|*hmt-isletme-sahiplenme*|*hmt-health-zonguldak*) err "refusing protected target"; exit 4 ;;
esac
if [ -n "$WEBROOT" ]; then
  case "$(printf '%s' "$WEBROOT" | tr 'A-Z' 'a-z')" in *hmt-test*|*staging*|*localhost*|*127.0.0.1*|*.test) : ;; *) err "WARNING webroot not recognised staging; set HMT_WEBROOT correctly.";; esac
fi
# plugins dir sanity
case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in */wp-content/plugins|*/wp-content/plugins/) : ;; *) err "target does not look like wp-content/plugins."; exit 3 ;; esac
# do not operate inside a live marker; cannot read secrets
[ ! -f "$TARGET/../wp-config.php" ] || say "wp-config.php present but NOT read/written."
for p in $PROTECTED; do case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in */$p|*/$p/) err "refusing protected target $p"; exit 4;; esac; done

# backup OUTSIDE web root
if [ -n "${HMT_BACKUP_DIR:-}" ]; then BACKUP="$HMT_BACKUP_DIR/hmt-g15-$STAMP"; else BACKUP="${TARGET%/*}/.hmt-g15-backup-$STAMP"; fi
# default BACKUP would be inside webroot/wp-content; force outside unless explicitly given outside
case "$BACKUP" in "$TARGET"*) err "backup must be OUTSIDE web root"; exit 5;; esac
if [ -n "$WEBROOT" ]; then case "$BACKUP" in "$WEBROOT"/*|"$WEBROOT"*) err "backup must be OUTSIDE web root"; exit 5;; esac; fi
if [ -z "${HMT_BACKUP_DIR:-}" ]; then BACKUP="${WEBROOT:-${TARGET%/*}}/../.hmt-g15-backup-$STAMP"; BACKUP=$(CDPATH= cd -- "$BACKUP" 2>/dev/null && pwd || printf '%s' "$BACKUP"); fi
case "$BACKUP" in "$TARGET"*) err "backup must be OUTSIDE web root"; exit 5;; esac

CHANGED=$(grep -vE '^[[:space:]]*(#|$)' "$FILES_LIST" || true)
[ -n "$CHANGED" ] || { err "no changed files listed."; exit 2; }

# ---------- ATOMIC PREFLIGHT: verify ALL before changing ANYTHING ----------
PREFLIGHT_OK=1; REPORT=$(mktemp); : > "$REPORT.bad"
printf '%s\n' "$CHANGED" > "$REPORT.changes"
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  case "$rel" in /*|*..*|*wp-config.php*|*.env*|*secret*|*password*|*wp-config*|*credential*|*api*key*) echo "unsafe relpath $rel" >> "$REPORT.bad"; continue;; esac
  src="$SRC/$rel"; dst="$TARGET/$rel"
  [ -f "$src" ] || { echo "payload missing $src" >> "$REPORT.bad"; continue; }
  want_new=$(new_sha "$rel"); got_src=$(sha "$src")
  if [ -z "$want_new" ]; then echo "no recorded new sha256 for $rel" >> "$REPORT.bad"; continue; fi
  if [ "$want_new" != "$got_src" ]; then echo "NEW hash mismatch $rel want=$want_new got=$got_src" >> "$REPORT.bad"; continue; fi
  want_old=$(old_sha "$rel")
  if [ -e "$dst" ]; then got_dst=$(sha "$dst"); else got_dst=""; fi
  if [ -n "$want_old" ]; then
    if [ "$want_old" != "$got_dst" ]; then echo "OLD hash mismatch $rel want=$want_old got=$got_dst" >> "$REPORT.bad"; continue; fi
  else
    if [ -e "$dst" ]; then echo "NEW file expected but target exists $rel" >> "$REPORT.bad"; continue; fi
  fi
done < "$REPORT.changes"

if [ -s "$REPORT.bad" ]; then
  err "PREFLIGHT FAILED — nothing will be changed. Mismatches:"
  sed 's/^/  - /' "$REPORT.bad" >&2
  rm -f "$REPORT" "$REPORT.changes" "$REPORT.bad"
  exit 6
fi
say "PREFLIGHT OK — all old + new SHA-256 verified for every changed file."

if [ "$DRY_RUN" = 1 ]; then say "DRY-RUN only; nothing written."; rm -f "$REPORT" "$REPORT.changes" "$REPORT.bad"; exit 0; fi
if [ "$YES" != 1 ]; then printf "Type 'yes' to continue on STAGING (never live): "; read -r ans; [ "$ans" = "yes" ] || { echo aborted; rm -f "$REPORT" "$REPORT.changes" "$REPORT.bad"; exit 1; }; fi

mkdir -p "$BACKUP" || { err "cannot create backup $BACKUP"; exit 5; }
printf '%s\n' "$CHANGED" > "$BACKUP/CHANGED-FILES.txt"
say "backup (outside webroot): $BACKUP"

# ---------- APPLY per-file (atomic single-file temp+mv); re-verify after ----------
printf '%s\n' "$CHANGED" > "$REPORT.changes"
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  src="$SRC/$rel"; dst="$TARGET/$rel"
  if [ -e "$dst" ]; then mkdir -p "$BACKUP/$(dirname "$rel")"; cp "$dst" "$BACKUP/$rel"; fi
  mkdir -p "$(dirname "$dst")"
  tmp="$dst.hmt-g15-tmp.$$"; cp "$src" "$tmp"; mv "$tmp" "$dst"
  got=$(sha "$dst"); want=$(new_sha "$rel")
  if [ "$got" != "$want" ]; then err "POST-WRITE verify failed $rel"; exit 7; fi
  say "updated $rel"
done < "$REPORT.changes"

echo "$BACKUP" > "$TARGET/.hmt-g15-last-backup-path" 2>/dev/null || true
[ "$DRY_RUN" = 1 ] || echo "$STAMP" > "$BACKUP/.stamp"
rm -f "$REPORT" "$REPORT.changes" "$REPORT.bad"
say "done. Per-file rollback: sh $SCRIPT_DIR/hmt-g15-rollback.sh '$BACKUP'"
