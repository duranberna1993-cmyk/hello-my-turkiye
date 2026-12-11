#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
repo="${1:?Kullanim: bash hazirla.sh <repo-koku>}"
php=${HMT_PHP:-/opt/cpanel/ea-php83/root/usr/bin/php}
mapfile -t changed < CHANGED.txt
mapfile -t created < CREATED.txt
for file in "${changed[@]}" "${created[@]}"; do [[ -f "$repo/$file" ]]; done
rm -rf payload
for file in "${changed[@]}" "${created[@]}"; do
    mkdir -p "payload/$(dirname "$file")"
    cp -p -- "$repo/$file" "payload/$file"
    if [[ "$file" == *.php ]]; then "$php" -l "payload/$file" | grep -q 'No syntax errors detected'; fi
done
wp=/home/hellomyt/public_html/hmt-test/wp-content
for file in "${changed[@]}"; do [[ -f "$wp/$file" ]]; done
for file in "${created[@]}"; do [[ ! -e "$wp/$file" ]]; done
(cd "$wp" && sha256sum "${changed[@]}") > BASE.sha256
cp BASE.sha256 BACKUP.sha256
(cd payload && find . -type f | sed 's|^\./||' | sort | xargs sha256sum) > CANDIDATE.sha256
cp CANDIDATE.sha256 PAYLOAD.sha256
sha256sum hazirla.sh kur.sh geri-al.sh kurtar.sh kurulum-ortak.sh staging-fiziksel.sh staging.php CHANGED.txt CREATED.txt BASE.sha256 BACKUP.sha256 CANDIDATE.sha256 PAYLOAD.sha256 > SHA256SUMS
echo "PASS bannerfix paketi hazir: ${#changed[@]} degisen + ${#created[@]} yeni; BASE canli sunucudan alindi"
