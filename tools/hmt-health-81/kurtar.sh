#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
package="$PWD"
source ./kurulum-ortak.sh

# Yarıda kesilen kurulumdan kurtarma: INSTALLED işaretine veya kurulum sonrası
# CANDIDATE durumuna bağlı değildir; yalnızca doğrulanmış yedeği kullanır.
# Fiziksel staging kimliği staging-fiziksel.sh ile (bootstrap'sız) doğrulandı;
# WordPress bootstrap kontrolü yalnız geri yükleme sonrası staging.php ile yapılır.
[[ -d BACKUP-original ]]
(cd BACKUP-original; sha256sum --strict -c "$package/BACKUP.sha256")

# Değişen dosyaların güncel hali BASE (kurulum öncesi) veya CANDIDATE (kurulum
# sonrası) durumunda olmalıdır. Üçüncü bir hash başka bir çalışmaya işaret eder:
# hiçbir şeyin üzerine yazılmaz, çakışma açıkça bildirilir ve kurtarma başarısız çıkar.
conflict=0
for file in "${changed[@]}"; do
    [[ -e "$wp/$file" ]] || { echo "CONFLICT $file: hedefte dosya yok, geri yüklenecek kaynak yok" >&2; conflict=1; continue; }
    actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
    if ! grep -Eq "^$actual[[:space:]]+$file\$" "$package/BASE.sha256" "$package/CANDIDATE.sha256"; then
        echo "CONFLICT $file: güncel içerik BASE veya CANDIDATE değil; başka çalışmaya ait olabilir, üzerine yazılmadı" >&2
        conflict=1
    fi
done
if (( conflict )); then
    echo "FAIL kurtarma: çakışan dosyalar var, hiçbir dosya değiştirilmedi; elle inceleme gerekli" >&2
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
        echo "KEEP $file: içerik aday hash'iyle uyuşmuyor, başka çalışmaya ait olabilir; silinmedi" >&2
        keep=1
    fi
done
if (( keep )); then
    echo "FAIL kurtarma: KEEP ile korunan dosyalar var, tam geri dönüş yapılamadı; çakışmayı elle çözün" >&2
    exit 1
fi
if [[ -f "$mode_backup" ]]; then
    script_mode=$(cat "$mode_backup")
    [[ "$script_mode" == 600 || "$script_mode" == 644 ]]
    chmod "$script_mode" "$wp/$public_script"
fi
(cd "$wp"; sha256sum --strict -c "$package/BASE.sha256")
for file in "${created[@]}"; do [[ ! -e "$wp/$file" ]]; done
rm -f -- INSTALLED
"$php" staging.php "$root"
echo "PASS kurtarma: doğrulanmış yedekten geri yükleme tamamlandı, oluşturulan dosyaların tamamı kaldırıldı"
