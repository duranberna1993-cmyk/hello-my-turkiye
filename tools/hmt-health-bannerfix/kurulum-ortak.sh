#!/usr/bin/env bash
package="$PWD"
root=/home/hellomyt/public_html/hmt-test
wp="$root/wp-content"
php=${HMT_PHP:-/opt/cpanel/ea-php83/root/usr/bin/php}
[[ "$(realpath "$wp")" == "$wp" ]]
exec 9>/home/hellomyt/.hmt-health-bannerfix-install.lock
flock -n 9
sha256sum --strict -c SHA256SUMS
source "$package/staging-fiziksel.sh"
mapfile -t changed < CHANGED.txt
mapfile -t created < CREATED.txt
for file in "${changed[@]}" "${created[@]}"; do
    [[ "$file" == plugins/* && "$(realpath -m "$wp/$file")" == "$wp/$file" && ! -L "$wp/$file" ]]
done

banner_file=${HMT_BANNER_FILE:-plugins/hmt-central-banner/assets/banner.css}
banner_sha=58907aa7d78fcae15f51ef1f6aefd0f4e2f0a5dfff0090cf7fd75f67fee44f49

verify_banner() {
    local actual
    if [[ ! -f "$wp/$banner_file" ]]; then
        echo "CONFLICT merkezî banner dosyası yok: $wp/$banner_file; HMT_BANNER_FILE ile gerçek yolu verin" >&2
        return 1
    fi
    actual=$(sha256sum "$wp/$banner_file" | cut -d' ' -f1)
    if [[ "$actual" != "$banner_sha" ]]; then
        echo "CONFLICT merkezî banner değişmiş: $banner_file sha=$actual beklenen=$banner_sha; işlem durduruldu" >&2
        return 1
    fi
}

replace_file() {
    local source="$1" target="$2" temporary
    temporary=$(mktemp "$(dirname "$target")/.hmt-bannerfix.XXXXXX") || return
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
            echo "CONFLICT $file: guncel icerik BASE veya CANDIDATE degil; baska calismaya ait olabilir, uzerine yazilmadi" >&2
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
            echo "KEEP $file: icerik aday hash'iyle uyusmuyor, baska calismaya ait olabilir; silinmedi" >&2
            failed=1
        fi
    done
    ((failed == 0)) || return 1
    (cd "$wp"; sha256sum --strict -c "$package/BASE.sha256") || return
    rm -f -- INSTALLED
    echo "PASS staging rollback"
}
