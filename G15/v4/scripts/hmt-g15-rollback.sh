#!/bin/sh
# HMT-G15-ADAY-V3 per-file rollback. Restores individual backed-up files; never deletes whole folders.
set -eu
TARGET="${HMT_TARGET_PLUGINS:-}"; BACKUP="${1:-}"
[ -n "$TARGET" ] || { echo "Set HMT_TARGET_PLUGINS." >&2; exit 2; }
if [ -z "$BACKUP" ] && [ -f "$TARGET/.hmt-g15-last-backup-path" ]; then BACKUP=$(head -n1 "$TARGET/.hmt-g15-last-backup-path"); fi
[ -n "$BACKUP" ] || { echo "backup dir required." >&2; exit 2; }; [ -d "$BACKUP" ] || { echo "backup not found $BACKUP" >&2; exit 2; }
[ "${HMT_CONFIRM_STAGING:-}" = "yes" ] || { echo "Refusing: set HMT_CONFIRM_STAGING=yes." >&2; exit 3; }
case "$(printf '%s' "$TARGET" | tr 'A-Z' 'a-z')" in *protected*|*travelpayouts*|*hmt-main-map*|*hmt-assistan*|*hmt-isletme-sahiplenme*) echo refusing; exit 4;; esac
FILES="$BACKUP/CHANGED-FILES.txt"
if [ -f "$FILES" ]; then LIST="$FILES"; else LIST="$BACKUP/.changes"; fi
if [ -f "$FILES" ]; then
  while IFS= read -r rel; do
    [ -n "$rel" ] || continue; case "$rel" in /*|*..*|*wp-config.php*|*.env*|*secret*|*password*) continue;; esac
    dst="$TARGET/$rel"
    if [ -e "$BACKUP/$rel" ]; then cp "$BACKUP/$rel" "$dst.hmt-g15-rb.tmp"; mv "$dst.hmt-g15-rb.tmp" "$dst"; echo "[rollback] restored $rel"; else echo "[rollback] no backup $rel (NOT deleted)"; fi
  done < "$FILES"
else
  ( cd "$BACKUP" && find . -type f ! -name '.stamp' ! -name 'CHANGED-FILES.txt' | sed 's|^\./||' | while IFS= read -r rel; do
      [ -n "$rel" ] || continue; case "$rel" in /*|*..*|*wp-config.php*|*.env*|*secret*|*password*) continue;; esac
      dst="$TARGET/$rel"; cp "$BACKUP/$rel" "$dst.hmt-g15-rb.tmp"; mv "$dst.hmt-g15-rb.tmp" "$dst"; echo "[rollback] restored $rel";
    done )
fi
echo "[rollback] complete (per-file; no folder deletion; nothing protected touched)"
