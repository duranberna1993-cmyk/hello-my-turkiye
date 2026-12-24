#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
R=wp-content/mu-plugins/hmt-business-profile-r16.php
F=wp-content/mu-plugins/hmt-profile-templates/profile-access.php
printf '%s  %s\n' \
 '4dae2ca852dc415e3b54852c25ec12e076a71d0d78ef510b8d39c8c6d8a88838' "$R" \
 '7430ab9e9eae50e860f0b8bbccd7d0be690ee0798f27c9a311fdc5b367b3f2f4' "$F" | sha256sum -c -
for f in "$R" "$F";do [ -f "$f" ] && [ ! -L "$f" ] || exit 1;done
B=$(mktemp -d "$HOME/HMT-R118B-PROFILE-POLISH.XXXXXXXX")
export B R F
cp -p "$R" "$B/chrome-before.php";cp -p "$R" "$B/chrome-candidate.php"
cp -p "$F" "$B/access-before.php";cp -p "$F" "$B/access-candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$b=getenv('B');$f=$b.'/chrome-candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
        function($m)use($lang,$cities_tr,$cities_en){

            $target=$m[1];

            $url=function_exists('hmt_r19_language_url')?hmt_r19_language_url($target):($target==='en'?$cities_en:$cities_tr);
OLD;
$z=<<<'NEW'
        function($m){

            $target=$m[1];
            $listing=(int)get_queried_object_id();
            $pair=class_exists('HMT_Membership_Portal_108')?HMT_Membership_Portal_108::pair($listing):null;
            $url=$pair&&!empty($pair[$target])?get_permalink($pair[$target]):(function_exists('hmt_r19_language_url')?hmt_r19_language_url($target):'');
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$z,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
$f=$b.'/access-candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
    $v=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes($raw),true)));
OLD;
$z=<<<'NEW'
    $raw=preg_replace('~</?(?:p|div|li|h[1-6]|br|section|article|ul|ol)\b[^>]*>~i',' ',$raw);
    $v=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes($raw),true)));
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$z,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R118B_ADAY_OK | TANIMSIZ_DEGISKEN_YOK | DIL_ESLESMESI | METIN_ARALIGI\n";
PHP
"$P" -l "$B/chrome-candidate.php";"$P" -l "$B/access-candidate.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
require getenv('B').'/access-candidate.php';
$p=(object)['post_excerpt'=>'','post_content'=>'<p>Kahvaltı</p><p>Önceki rehber kaydı.</p>'];
if(hmt_r118_summary($p)!=='Kahvaltı Önceki rehber kaydı.')exit(1);
if(HMT_Membership_Portal_108::pair(10909)!==['tr'=>10909,'en'=>10910])exit(1);
echo "R118B_TEST_OK | 2/2\n";
PHP
if [ "$MODE" = --check ];then echo "R118B_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$R" "$B/chrome-before.php";cmp -s "$F" "$B/access-before.php"
rollback(){
 cp -p "$B/chrome-before.php" "$B/r.php" && mv -f "$B/r.php" "$R"
 cp -p "$B/access-before.php" "$B/f.php" && mv -f "$B/f.php" "$F"
 echo "R118B_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/chrome-candidate.php" "$R"
mv -f "$B/access-candidate.php" "$F"
"$P" -l "$R";"$P" -l "$F"
trap - EXIT
sha256sum "$R" "$F"
echo "R118B_OK | YEDEK=$B"
