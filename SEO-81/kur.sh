#!/bin/bash
set -Eeuo pipefail
umask 077
export LC_ALL=C
root=/home/hellomyt/public_html/hmt-test
base=/home/hellomyt/.hmt-seo-81-backups
php=/opt/cpanel/ea-php83/root/usr/bin/php
package=$(cd -- "$(dirname -- "$0")" && pwd -P)
mode=${1:-}
files=(hmt-central-registry/includes/class-hmt-topic-seo.php hmt-design-center/includes/central-content-management.php)
fail() { echo "DUR: $*" >&2; exit 1; }
case "$mode" in
    --check|--apply) [[ $# == 1 ]] || fail "Parametre" ;;
    --rollback) [[ $# == 2 && $2 =~ ^[0-9]{8}-[0-9]{6}-[a-zA-Z0-9]{6}$ ]] || fail "Yedek kimliği" ;;
    *) fail "--check | --apply | --rollback YEDEK_KIMLIGI" ;;
esac
[[ "$(realpath "$root")" == "$root" && -f "$root/wp-load.php" && ! -L "$root/wp-load.php" ]] || fail "Staging yolu"
[[ "$package/" != /home/hellomyt/public_html/* ]] || fail "Paketi web dizini dışında açın"
plugins="$root/wp-content/plugins"
for file in "${files[@]}"; do
    target="$plugins/$file"
    [[ -f "$target" && "$(realpath "$target")" == "$target" && -O "$target" && -w "$(dirname "$target")" ]] || fail "$file"
done
[[ -x "$php" ]] || fail "PHP 8.3"
command -v flock >/dev/null || fail "flock"
[[ ! -L "$base" ]] || fail "Yedek yolu"
mkdir -p "$base"
[[ "$(realpath "$base")" == "$base" && -O "$base" && "$(stat -c %a "$base")" == 700 ]] || fail "Yedek izinleri"
exec 9>"$base/lock"
flock -n 9 || fail "Başka bir kurulum çalışıyor"
cd "$package"
sha256sum -c SHA256SUMS
identity() {
    "$php" -r '
        if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80400) exit(1);
        $_SERVER["HTTP_HOST"]="staging.hellomyturkiye.com";
        $_SERVER["REQUEST_URI"]="/";
        $_SERVER["HTTPS"]="on";
        require $argv[1]."/wp-load.php";
        global $wpdb;
        if (DB_NAME!=="hellomyt_hmttest" || $wpdb->prefix!=="wpjm_"
            || (string)get_option("blog_public")!=="0"
            || untrailingslashit(get_option("home"))!=="https://staging.hellomyturkiye.com"
            || untrailingslashit(get_option("siteurl"))!=="https://staging.hellomyturkiye.com"
            || !is_callable(["HMT_Registry","province_for_page"])
            || count(HMT_Registry::catalog()["provinces"])!==81
            || !class_exists("WP_HTML_Tag_Processor") || !function_exists("pll_get_post")
            || !function_exists("hmt_dc_cm_cities") || !function_exists("hmtzhb_bridge_content")) exit(1);
        if ($argv[2]==="candidate" && (!is_callable(["HMT_Registry_Topic_SEO","values"])
            || !function_exists("hmt_dc_cm_seo_save") || count(HMT_Registry_Topic_SEO::topics("duzce","tr"))!==23)) exit(1);
        echo "\nHMT_STAGING_OK\n";
    ' "$root" "$1" | grep -Fx HMT_STAGING_OK
}
hash_file() { sha256sum "$1" | cut -d' ' -f1; }
matches() { (cd "$1" && sha256sum -c "$2"); }
replace() {
    local source=$1 target=$2 expected=$3 tmp
    tmp=$(mktemp "$(dirname "$target")/.hmt-seo-XXXXXX") || return 1
    if ! cp -- "$source" "$tmp" || ! chmod --reference="$target" "$tmp" ||
        [[ "$(hash_file "$tmp")" != "$(hash_file "$source")" || "$(hash_file "$target")" != "$expected" ]] ||
        ! mv -fT -- "$tmp" "$target"; then
        rm -f -- "$tmp"
        return 1
    fi
}
if [[ "$mode" == --rollback ]]; then
    backup="$base/$2"
    [[ "$(realpath "$backup")" == "$backup" ]] || fail "Yedek yolu"
    matches "$backup" "$package/BASE.sha256"
    source_dir="$backup"
    initial_list="$package/NEW.sha256"
    final_list="$package/BASE.sha256"
    state=baseline
else
    source_dir="$package/payload"
    initial_list="$package/BASE.sha256"
    final_list="$package/NEW.sha256"
    state=candidate
fi
matches "$plugins" "$initial_list"
matches "$source_dir" "$final_list"
for file in "${files[@]}"; do "$php" -l "$source_dir/$file"; done
identity baseline || fail "Staging kimliği veya API"
if [[ "$mode" == --check ]]; then echo "CHECK OK"; exit 0; fi
snapshot=$(mktemp -d "$base/$(date +%Y%m%d-%H%M%S)-XXXXXX")
echo "Yedek: $snapshot"
(cd "$plugins" && cp -p --parents "${files[@]}" "$snapshot/")
matches "$snapshot" "$initial_list"
recover() {
    local code=$? file current
    trap - EXIT INT TERM HUP
    set +e
    for file in "${files[@]}"; do
        current=$(hash_file "$plugins/$file")
        if [[ "$current" == "$(hash_file "$source_dir/$file")" ]]; then
            replace "$snapshot/$file" "$plugins/$file" "$current" || echo "Geri dönüş hatası: $file" >&2
        fi
    done
    if matches "$plugins" "$initial_list"; then echo "AUTO-ROLLBACK OK"; else echo "YEDEĞİ KONTROL EDİN: $snapshot" >&2; fi
    exit "$code"
}
trap recover EXIT
trap 'exit 1' INT TERM HUP
for file in "${files[@]}"; do
    replace "$source_dir/$file" "$plugins/$file" "$(hash_file "$snapshot/$file")"
done
matches "$plugins" "$final_list"
identity "$state" || fail "Kurulum sonrası kontrol"
trap - EXIT INT TERM HUP
echo "$mode OK"

