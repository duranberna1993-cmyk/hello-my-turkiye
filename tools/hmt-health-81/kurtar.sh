#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
source ./kurulum-ortak.sh

# Yarıda kesilen kurulumdan kurtarma: INSTALLED işaretine veya kurulum sonrası
# CANDIDATE durumuna bağımlı değildir; yalnızca doğrulanmış yedeği kullanır.
[[ -d BACKUP-original ]]
(cd BACKUP-original; sha256sum --strict -c "$package/BACKUP.sha256")
for file in "${changed[@]}"; do
    replace_file "BACKUP-original/$file" "$wp/$file"
done
for file in "${created[@]}"; do
    [[ ! -e "$wp/$file" ]] && continue
    expected=$(grep " $file\$" "$package/CANDIDATE.sha256" | cut -d' ' -f1)
    actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
    if [[ "$expected" == "$actual" ]]; then
        rm -f -- "$wp/$file"
    else
        echo "KEEP $file: içerik aday hash'iyle uyuşmuyor, başka çalışmaya ait olabilir; silinmedi" >&2
    fi
done
if [[ -f "$mode_backup" ]]; then
    script_mode=$(cat "$mode_backup")
    [[ "$script_mode" == 600 || "$script_mode" == 644 ]]
    chmod "$script_mode" "$wp/$public_script"
fi
(cd "$wp"; sha256sum --strict -c "$package/BASE.sha256")
rm -f -- INSTALLED
echo "PASS kurtarma: doğrulanmış yedekten geri yükleme tamamlandı"
