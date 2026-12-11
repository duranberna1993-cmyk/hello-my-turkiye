#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
repo="${1:?Kullanim: bash hazirla.sh <repo-koku>}"
php=${HMT_PHP:-/opt/cpanel/ea-php83/root/usr/bin/php}
mapfile -t changed < CHANGED.txt
mapfile -t created < CREATED.txt
for file in "${changed[@]}" "${created[@]}"; do [[ -f "$repo/$file" ]]; done

# Gercek PHP kabul testi aday kaynaklar uzerinde (kurulum oncesi kanit).
"$php" "$package/shared-editorial-test.php" "$repo"

rm -rf payload
for file in "${changed[@]}" "${created[@]}"; do
    mkdir -p "payload/$(dirname "$file")"
    cp -p -- "$repo/$file" "payload/$file"
    if [[ "$file" == *.php ]]; then "$php" -l "payload/$file" | grep -q 'No syntax errors detected'; fi
done
for file in "${changed[@]}" "${created[@]}"; do cmp -s "payload/$file" "$repo/$file"; done
wp=/home/hellomyt/public_html/hmt-test/wp-content
banner_file=plugins/hmt-central-banner/hmt-central-banner.php
if [[ ! -f "$wp/$banner_file" ]]; then
    echo "CONFLICT merkezî banner dosyası yok: $wp/$banner_file" >&2
    exit 1
fi
banner_actual=$(sha256sum "$wp/$banner_file" | cut -d' ' -f1)
if [[ "$banner_actual" != 58907aa7d78fcae15f51ef1f6aefd0f4e2f0a5dfff0090cf7fd75f67fee44f49 ]]; then
    echo "CONFLICT merkezî banner değişmiş: $banner_file sha=$banner_actual; kurulum hazırlanmadı" >&2
    exit 1
fi
for file in "${changed[@]}"; do [[ -f "$wp/$file" ]]; done
for file in "${created[@]}"; do [[ ! -e "$wp/$file" ]]; done
while read -r expected file; do
    actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
    if [[ "$actual" != "$expected" ]]; then
        echo "CONFLICT $file: canli icerik dogrulanmis 45f53b1 BASE hash'iyle uyusmuyor; otomatik kabul edilmedi, kurulum hazirlanmadi" >&2
        exit 1
    fi
done < BASE.sha256
(cd "$wp" && sha256sum "${changed[@]}") > BACKUP.sha256
(cd payload && find . -type f | sed 's|^\./||' | sort | xargs sha256sum) > CANDIDATE.sha256
cp CANDIDATE.sha256 PAYLOAD.sha256
sha256sum hazirla.sh kur.sh geri-al.sh kurtar.sh kurulum-ortak.sh staging-fiziksel.sh staging.php shared-editorial-test.php CHANGED.txt CREATED.txt BASE.sha256 BACKUP.sha256 CANDIDATE.sha256 PAYLOAD.sha256 > SHA256SUMS
echo "PASS hmt-central-content paketi hazir: ${#changed[@]} degisen + ${#created[@]} yeni; BASE 45f53b1 pinli, merkezî banner SHA dogrulandi, aday PHP testi gecti"
