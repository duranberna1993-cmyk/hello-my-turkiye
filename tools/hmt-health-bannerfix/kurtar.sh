#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
source ./kurulum-ortak.sh

[[ -d BACKUP-original ]]
(cd BACKUP-original; sha256sum --strict -c "$package/BACKUP.sha256")

conflict=0
for file in "${changed[@]}"; do
    [[ -e "$wp/$file" ]] || { echo "CONFLICT $file: hedefte dosya yok, geri yuklenecek kaynak yok" >&2; conflict=1; continue; }
    actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
    if ! grep -Eq "^$actual[[:space:]]+$file\$" "$package/BASE.sha256" "$package/CANDIDATE.sha256"; then
        echo "CONFLICT $file: guncel icerik BASE veya CANDIDATE degil; baska calismaya ait olabilir, uzerine yazilmadi" >&2
        conflict=1
    fi
done
if (( conflict )); then
    echo "FAIL kurtarma: cakisan dosyalar var, hicbir dosya degistirilmedi; elle inceleme gerekli" >&2
    exit 1
fi

for file in "${changed[@]}"; do
    replace_file "BACKUP-original/$file" "$wp/$file"
done

keep=0
for file in "${created[@]}"; do
    [[ -e "$wp/$file" ]] || continue
    expected=$(grep " $file\$" "$package/CANDIDATE.sha256" | cut -d' ' -f1)
    actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
    if [[ "$expected" == "$actual" ]]; then
        rm -f -- "$wp/$file"
    else
        echo "KEEP $file: icerik aday hash'iyle uyusmuyor, baska calismaya ait olabilir; silinmedi" >&2
        keep=1
    fi
done
if (( keep )); then
    echo "FAIL kurtarma: KEEP ile korunan dosyalar var, tam geri donus yapilamadi; cakismayi elle cozin" >&2
    exit 1
fi
(cd "$wp"; sha256sum --strict -c "$package/BASE.sha256")
verify_banner
for file in "${created[@]}"; do [[ ! -e "$wp/$file" ]]; done
rm -f -- INSTALLED
"$php" staging.php "$root"
echo "PASS kurtarma: dogrulanmis yedekten geri yukleme tamamlandi"
