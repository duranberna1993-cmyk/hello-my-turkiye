#!/bin/sh
# Offline test runner for HMT-G15-ADAY. No server, no DB, no network. Real `php -l` + real staging = NOT performed.
set -eu
HERE=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
ADAY=$(CDPATH= cd -- "$HERE/.." && pwd)
SRC="$ADAY/plugins"
KAYNAK="${KAYNAK:-$ADAY/../kaynak}"
OUT="$ADAY/reports/results"; mkdir -p "$OUT"

echo "== source integrity (kaynak unchanged) =="
( cd "$KAYNAK" && shasum -a 256 -c "$KAYNAK/../SHA256SUMS.txt" ) | tail -1
( cd "$KAYNAK" && shasum -a 256 -c "$KAYNAK/../SHA256SUMS.txt" | grep -vc ': OK' || true ) | xargs echo "non-OK count:"

echo "== PHP lint (php-wasm real PHP 8.3 parser) =="
node "$HERE/php-lint-wasm.mjs" "$KAYNAK" "$SRC" | tee "$OUT/php-lint.json"
echo "== PHP lint (php-parser) =="
node "$HERE/php-lint.mjs" "$KAYNAK" "$SRC" | tee "$OUT/php-lint-parser.json"

echo "== JS syntax (node --check) =="
JSN=0; JSBAD=0
for d in "$KAYNAK" "$SRC"; do
  for f in $(find "$d" -name '*.js' -not -path '*/node_modules/*'); do JSN=$((JSN+1)); node --check "$f" >/dev/null 2>&1 || { echo "JS_FAIL $f"; JSBAD=$((JSBAD+1)); }; done
done
echo "{\"js_files\":$JSN,\"fail\":$JSBAD}" | tee "$OUT/js-syntax.json"

echo "== TR/EN data equality =="
node "$HERE/tr-en-data-test.mjs" | tee "$OUT/tr-en-data.json"

echo "== TR/EN render parity + first-HTML + no duplicate id + no hmt-test =="
node "$HERE/parity-test.mjs" | tee "$OUT/parity.json"

echo "== Chromium 320/390/768/1440 (offline synthetic first-HTML) =="
node "$HERE/browser-test.mjs" | tee "$OUT/browser.json"

echo "ALL OFFLINE TESTS COMPLETE"
