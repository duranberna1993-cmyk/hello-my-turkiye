#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
d=$(mktemp -d)
trap 'rm -f -- "$d/en.html" "$d/tr.html"; rmdir -- "$d"' EXIT
here=$(cd "$(dirname "$0")" && pwd)
origin=https://staging.hellomyturkiye.com
for lang in en tr; do
  if [ "$lang" = en ]; then path=/en/cities/zonguldak/; else path=/sehirler/zonguldak/; fi
  code=$(curl -fsS --max-time 22 -H 'Cache-Control: no-cache' -o "$d/$lang.html" -w '%{http_code}' \
    "$origin$path?hmt_konu=hearing_aids&hmt_accept=${d##*.}")
  test "$code" = 200
  php "$here/staging-http-kabul.php" "$d/$lang.html" "$(printf %s "$lang" | tr '[:lower:]' '[:upper:]')"
done
