#!/usr/bin/env bash
set -euo pipefail
umask 022
package=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
root=$(cd -- "$HOME/public_html/hmt-test" && pwd -P)
content="$root/wp-content"
php -r '
    $root=$argv[1];
    if (basename($root)!=="hmt-test" || !is_file($root."/wp-load.php")) exit(2);
    define("DISABLE_WP_CRON",true);
    require $root."/wp-load.php";
    global $wpdb;
    $staging="https://hellomyturkiye.com/hmt-test";
    if (rtrim((string)get_option("home"),"/")!==$staging
        || rtrim((string)get_option("siteurl"),"/")!==$staging
        || realpath(ABSPATH)!==$root || $wpdb->prefix!=="wpjm_"
        || realpath(WP_CONTENT_DIR)!==$root."/wp-content"
        || realpath(WP_PLUGIN_DIR)!==$root."/wp-content/plugins"
        || WPMU_PLUGIN_DIR!==$root."/wp-content/mu-plugins") exit(3);
    if ((defined("HMT_SEO_STAGING_APPLY") && HMT_SEO_STAGING_APPLY===true)
        || (defined("HMT_SEO_DENTISTRY_ATOMIC_APPLY") && HMT_SEO_DENTISTRY_ATOMIC_APPLY===true)) exit(4);
    echo "Verified staging WordPress. Application flags inactive.\n";
' "$root"
(cd "$package/payload" && sha256sum -c ../payload.sha256)
(cd "$content" && sha256sum -c "$package/installed.sha256")
loader=mu-plugins/hmt-protected-preview.php
while read -r checksum file; do
    [[ ! -e "$content/$file" && ! -L "$content/$file" ]] || { echo "Destination already exists: $file" >&2; exit 1; }
    dir=$(dirname "$content/$file")
    while [[ "$dir" != "$content" ]]; do
        [[ ! -L "$dir" ]] || { echo "Destination contains a symlink" >&2; exit 1; }
        dir=$(dirname "$dir")
    done
done < "$package/payload.sha256"
installed=()
rollback() {
    local status=$?
    if (( status != 0 )); then
        for file in "${installed[@]}"; do rm -f -- "$file"; done
    fi
}
trap rollback EXIT
copy_verified() {
    local file=$1 expected=$2 dest="$content/$1" tmp
    mkdir -p -- "$(dirname "$dest")"
    tmp=$(mktemp "$(dirname "$dest")/.hmt-preview.XXXXXXXX")
    installed+=("$tmp")
    install -m 0644 -- "$package/payload/$file" "$tmp"
    printf '%s  %s\n' "$expected" "$tmp" | sha256sum -c --status -
    ln -- "$tmp" "$dest"
    installed+=("$dest")
    rm -f -- "$tmp"
}
while read -r checksum file; do
    if [[ "$file" == "$loader" ]]; then loader_sha=$checksum; continue; fi
    copy_verified "$file" "$checksum"
done < "$package/payload.sha256"
copy_verified "$loader" "$loader_sha"
(cd "$content" && sha256sum -c "$package/payload.sha256")
echo 'Staging preview files installed. WordPress → Araçlar → HMT Aday Önizlemesi.'
