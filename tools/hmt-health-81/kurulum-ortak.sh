#!/usr/bin/env bash
package="$PWD"
root=/home/hellomyt/public_html/hmt-test
wp="$root/wp-content"
php=${HMT_PHP:-/opt/cpanel/ea-php83/root/usr/bin/php}
public_script=plugins/hmt-central-core/modules/integrated-pilot/assets/zonguldak-food.js
mode_backup=BACKUP-original/hmt-food-js.mode
[[ "$(realpath "$wp")" == "$wp" ]]
exec 9>/home/hellomyt/.hmt-health-81-install.lock
flock -n 9
sha256sum --strict -c SHA256SUMS
source "$package/staging-fiziksel.sh"
[[ "$(realpath "$wp/$public_script")" == "$wp/$public_script" ]]
mapfile -t changed < CHANGED.txt
mapfile -t created < CREATED.txt
for file in "${changed[@]}" "${created[@]}"; do
    [[ "$file" == plugins/* && "$(realpath -m "$wp/$file")" == "$wp/$file" && ! -L "$wp/$file" ]]
done

replace_file() {
    local source="$1" target="$2" temporary
    temporary=$(mktemp "$(dirname "$target")/.hmt-health.XXXXXX") || return
    if [[ -f "$target" ]]; then chmod --reference="$target" "$temporary"; else chmod 0644 "$temporary"; fi
    if ! cat -- "$source" > "$temporary" || ! mv -f -- "$temporary" "$target"; then
        rm -f -- "$temporary"
        return 1
    fi
}

restore() {
    (cd BACKUP-original; sha256sum --strict -c "$package/BACKUP.sha256") || return
    local file actual expected failed=0 conflict=0
    for file in "${changed[@]}"; do
        if ! actual=$(sha256sum "$wp/$file" 2>/dev/null | cut -d' ' -f1); then failed=1; continue; fi
        if ! grep -Eq "^$actual[[:space:]]+$file\$" "$package/BASE.sha256" "$package/CANDIDATE.sha256"; then
            echo "CONFLICT $file: güncel içerik BASE veya CANDIDATE değil; başka çalışmaya ait olabilir, üzerine yazılmadı" >&2
            conflict=1
        fi
    done
    ((conflict == 0)) || return 1
    for file in "${changed[@]}"; do
        replace_file "BACKUP-original/$file" "$wp/$file" || failed=1
    done
    for file in "${created[@]}"; do
        [[ -e "$wp/$file" ]] || continue
        expected=$(grep " $file\$" "$package/CANDIDATE.sha256" | cut -d' ' -f1)
        actual=$(sha256sum "$wp/$file" | cut -d' ' -f1)
        if [[ "$expected" == "$actual" ]]; then
            rm -f -- "$wp/$file" || failed=1
        else
            echo "KEEP $file: içerik aday hash'iyle uyuşmuyor, başka çalışmaya ait olabilir; silinmedi" >&2
            failed=1
        fi
    done
    local script_mode
    script_mode=$(cat "$mode_backup") || return
    [[ "$script_mode" == 600 || "$script_mode" == 644 ]] || return 1
    chmod "$script_mode" "$wp/$public_script" || failed=1
    ((failed == 0)) || return 1
    (cd "$wp"; sha256sum --strict -c "$package/BASE.sha256") || return
    rm -f -- INSTALLED
    echo "PASS staging rollback"
}
