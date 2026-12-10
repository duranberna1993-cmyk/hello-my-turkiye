#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
repo="${1:?Kullanim: bash hazirla.sh <repo-koku>}"
php=/opt/cpanel/ea-php83/root/usr/bin/php
[[ -e "$repo/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php" ]]
mapfile -t changed < CHANGED.txt
mapfile -t created < CREATED.txt
rm -rf payload
for file in "${changed[@]}" "${created[@]}"; do
    [[ -f "$repo/$file" ]]
    mkdir -p "payload/$(dirname "$file")"
    cp -p -- "$repo/$file" "payload/$file"
    if [[ "$file" == *.php ]]; then "$php" -l "payload/$file"; fi
done
(cd payload && sha256sum --strict -c "$package/CANDIDATE.sha256")
echo "PASS payload hazir: 2 degisen + 12 yeni dosya, SHA-256 dogrulandi"
