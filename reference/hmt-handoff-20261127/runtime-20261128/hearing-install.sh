#!/usr/bin/env bash
set -Eeuo pipefail
script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
umask 077
cd "$HOME/public_html/hmt-test"
[[ "$(pwd -P)" == "$HOME/public_html/hmt-test" ]]
php -r 'define("DISABLE_WP_CRON",true);require "wp-load.php";global $wpdb;if(rtrim((string)get_option("home"),"/")!=="https://hellomyturkiye.com/hmt-test"||rtrim((string)get_option("siteurl"),"/")!=="https://hellomyturkiye.com/hmt-test"||$wpdb->prefix!=="wpjm_"||realpath(ABSPATH)!==getcwd()||realpath(WP_PLUGIN_DIR)!==getcwd()."/wp-content/plugins")exit(4);$p=get_page_by_path("sign-in-2");if(!$p||$p->ID!==1934||$p->post_status!=="publish"||$p->post_password!==""||get_permalink($p->ID)!=="https://hellomyturkiye.com/hmt-test/sign-in-2/")exit(5);'
dir=wp-content/plugins/hmt-hearing-aids-zonguldak
f="$dir/first-render.en.json"
expected=76b4ff2242c5310588f1b42b48db101290d9db0f845b21d7fe3abe85154c9f0e
[[ -f "$f" && ! -L "$f" && "$(realpath "$f")" == "$PWD/$f" ]]
check(){ printf '%s  %s\n' "$2" "$1" | sha256sum -c --status -; }
check "$f" "$expected"
backup=$(mktemp -d "$HOME/hmt-hearing-en.XXXXXXXX")
cp -p -- "$f" "$backup/original.json"
check "$backup/original.json" "$expected"
cp -p -- "$dir/first-render.json" "$backup/first-render.json"
cp -- "$script_dir/hearing-check.php" "$backup/check.php"
php -r '$s=file_get_contents($argv[1]);$n=str_replace("{{page:sign-in-2}}","{{site}}sign-in-2/",$s,$count);if($count!==1||!is_array(json_decode($n,true)))exit(6);echo $n;' "$f" > "$backup/first-render.en.json"
php "$backup/check.php" "$backup/first-render.en.json"
tmp=$(mktemp "$(dirname "$f")/.hmt-hearing.XXXXXXXX")
trap 'rm -f -- "$tmp"' EXIT
cp -- "$backup/first-render.en.json" "$tmp"
chmod --reference="$f" "$tmp"
check "$f" "$expected"
next=$(sha256sum < "$tmp" | cut -d ' ' -f1)
mv -T -- "$tmp" "$f"
check "$f" "$next"
printf 'HMT_HEARING_READY %s %s\n' "${backup##*/}" "$next"
