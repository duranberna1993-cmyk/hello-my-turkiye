#!/usr/bin/env bash
# Refactored wrapper for the original HTTP diagnosis, for use only after approval.
set -Eeuo pipefail
umask 077
root=/home/hellomyt/public_html/hmt-test
probefile="$(cd "$(dirname "$0")" && pwd)/${1:-01-http-probe.php}"
case "${probefile##*/}" in 01-http-probe.php|02-load-layout-probe.php) ;; *) exit 2 ;; esac
cd "$root"
test "$(pwd -P)" = "$root"
test -d wp-content/mu-plugins
d=$(mktemp -d /home/hellomyt/hmt-hear-http.XXXXXXXX)
p="$root/wp-content/mu-plugins/zz-hmt-hear-diag-${d##*.}.php"
trap 'rm -f -- "$p" "$d/key" "$d/header" "$d/probe" "$d/trace" "$d/body" "$d/headers"; rmdir -- "$d"' EXIT
sed "s|__DIR_PRIVATE__|$d|" "$probefile" > "$d/probe"
php -l "$d/probe" >/dev/null
openssl rand -hex 32 > "$d/key"
{ printf 'X-HMT-Hearing-Diag: '; cat "$d/key"; } > "$d/header"
test ! -e "$p"
cp "$d/probe" "$p"
curl -fsS --max-time 22 -H @"$d/header" -H 'Cache-Control: no-cache' -D "$d/headers" -o "$d/body" \
    "https://staging.hellomyturkiye.com/en/cities/zonguldak/?hmt_konu=hearing_aids&hmt_diag=${d##*.}"
grep -Ei '^(HTTP/|x-litespeed-cache|cache-control:)' "$d/headers"
test -s "$d/trace"
cat "$d/trace"
printf '\n'
