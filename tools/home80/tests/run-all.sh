#!/bin/sh
# Offline fixtures only. This never contacts a site or a database.
set -eu
ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/../../.." && pwd)
for t in slots-test bulk-test legacy-extract-test merge-test guide-urls-test page-context-test route-policy-test turkish-suffix-test footer-test installer-rollback-test; do
  echo "== $t"
  php "$ROOT/tools/home80/tests/$t.php" "$ROOT"
done
echo "TÜM ÇEVRİMDIŞI TESTLER GEÇTİ"
