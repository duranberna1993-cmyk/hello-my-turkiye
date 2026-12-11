#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
source ./kurulum-ortak.sh
[[ -f INSTALLED && -d BACKUP-original ]]
(cd "$wp"; sha256sum --strict -c "$package/CANDIDATE.sha256")
restore
verify_banner
"$php" staging.php "$root"
mv BACKUP-original "BACKUP-original-$(date +%Y%m%d-%H%M%S)"
