#!/bin/sh
# TEST-ONLY proof for the V6 install/rollback safety contract. Runs entirely
# under a fresh /tmp sandbox via HMT_G15_TEST_MODE; it never touches a real
# server, the live root, or the network.
#
# Usage: sh test-install.sh [--php-bin /path/to/php8.3]
set -eu
PKG=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
PHP_BIN=${PHP_BIN:-php}
while [ $# -gt 0 ]; do
  case "$1" in
    --php-bin) PHP_BIN=$2; shift 2 ;;
    *) echo "unknown argument: $1" >&2; exit 2 ;;
  esac
done
if command -v sha256sum >/dev/null 2>&1; then HASH_IMPL=gnu; else HASH_IMPL=bsd; fi
sha() {
  if [ "$HASH_IMPL" = gnu ]; then sha256sum "$1" | awk '{print $1}';
  else shasum -a 256 "$1" | awk '{print $1}'; fi
}
ROOT=$(mktemp -d /tmp/hmt-v6-pkg-test.XXXXXX)
trap 'rm -rf "$ROOT"' EXIT
export HMT_G15_TEST_MODE=1
export HMT_G15_TEST_ROOT="$ROOT"
LIVE="$ROOT/public_html"
STAGING="$LIVE/hmt-test"
PLUGINS="$STAGING/wp-content/plugins"
BACKUPS="$ROOT/hmt-g15-backups"
mkdir -p "$PLUGINS" "$BACKUPS" "$LIVE/wp-content/plugins"

seed_before() {
  while IFS= read -r entry; do
    rel=${entry#*  }
    mkdir -p "$PLUGINS/$(dirname -- "$rel")"
    cp "$PKG/files/rollback/plugins/$rel" "$PLUGINS/$rel"
  done < "$PKG/SHA256-BEFORE.txt"
}
verify_state() {
  manifest=$1
  while IFS= read -r entry; do
    want=${entry%% *}
    rel=${entry#*  }
    got=$(sha "$PLUGINS/$rel")
    [ "$got" = "$want" ] || { echo "ASSERT FAILED: $rel want=$want got=$got" >&2; exit 1; }
  done < "$manifest"
}
expect_fail() {
  code=$1; shift
  set +e
  "$@" > "$ROOT/last-out.txt" 2>&1
  rc=$?
  set -e
  [ "$rc" = "$code" ] || { echo "ASSERT FAILED: expected exit $code, got $rc for: $*" >&2; cat "$ROOT/last-out.txt" >&2; exit 1; }
}

seed_before
echo '== 1) dry-run writes nothing =='
sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --dry-run --yes
verify_state "$PKG/SHA256-BEFORE.txt"
[ -z "$(ls -A "$BACKUPS")" ] || { echo 'ASSERT FAILED: dry-run created a backup' >&2; exit 1; }

echo '== 2) install applies 3 files =='
sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/run1" --yes
verify_state "$PKG/SHA256-AFTER.txt"

echo '== 3) rollback restores BEFORE =='
sh "$PKG/rollback.sh" --web-root "$STAGING" --plugins "$PLUGINS" --backup "$BACKUPS/run1" --yes
verify_state "$PKG/SHA256-BEFORE.txt"

echo '== 4) live root is refused =='
expect_fail 3 sh "$PKG/install.sh" --web-root "$LIVE" --plugins "$LIVE/wp-content/plugins" --php-bin "$PHP_BIN" --yes

echo '== 5) wrong BEFORE hash is refused before any write =='
echo '<?php // tampered' >> "$PLUGINS/hmt-central-registry/includes/class-hmt-topic-seo.php"
expect_fail 5 sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/bad" --yes
[ ! -e "$BACKUPS/bad" ] || { echo 'ASSERT FAILED: failed preflight created a backup' >&2; exit 1; }
seed_before

echo '== 6) symlink target is refused =='
rel=hmt-design-center/includes/beaches-editorial.php
mv "$PLUGINS/$rel" "$ROOT/real-beaches.php"
ln -s "$ROOT/real-beaches.php" "$PLUGINS/$rel"
expect_fail 5 sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/bad" --yes
rm "$PLUGINS/$rel"
mv "$ROOT/real-beaches.php" "$PLUGINS/$rel"

echo '== 7) injected write failure triggers automatic rollback =='
(
  export HMT_G15_TEST_FAIL_AFTER=2
  expect_fail 7 sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/run-fail" --yes
)
verify_state "$PKG/SHA256-BEFORE.txt"

echo '== 8) an existing backup path is never reused =='
expect_fail 4 sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/run1" --yes
verify_state "$PKG/SHA256-BEFORE.txt"
sh "$PKG/install.sh" --web-root "$STAGING" --plugins "$PLUGINS" --php-bin "$PHP_BIN" --backup "$BACKUPS/run2" --yes
verify_state "$PKG/SHA256-AFTER.txt"

echo '== 9) rollback dry-run writes nothing, then restores =='
sh "$PKG/rollback.sh" --web-root "$STAGING" --plugins "$PLUGINS" --backup "$BACKUPS/run2" --dry-run --yes
verify_state "$PKG/SHA256-AFTER.txt"
sh "$PKG/rollback.sh" --web-root "$STAGING" --plugins "$PLUGINS" --backup "$BACKUPS/run2" --yes
verify_state "$PKG/SHA256-BEFORE.txt"

echo 'V6 PACKAGE SAFETY TESTS OK (9 scenarios, sandbox only)'