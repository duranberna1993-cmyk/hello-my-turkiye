#!/usr/bin/env bash
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
D="$PWD/wp-content/plugins"
files=("$D/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php" "$D/hmt-design-center/hmt-design-center.php" "$D/hmt-central-core/modules/integrated-pilot/includes/zonguldak-candidate-catalog.php" "$D/hmt-central-core/modules/integrated-pilot/includes/zonguldak-73-candidates.json" "$D/hmt-central-core/includes/hmt-common-topic-pages.json" "$D/hmt-design-center/includes/listing-card-actions.php" "$PWD/wp-content/mu-plugins/hmt-r16-empty.php")
hashes=('10d7a9ec30599a8979f61781c0298ce32e51db5eec211a7c5a82caba0759fcfa' '0bc6e78115a77acdf947f728f2538d35c59979d7b94c9e212120aab90dd202ac' 'bccb22d4f9b6d4c060b825e6192febaf39d9f759aa569dd0593548f4d9baed2a' 'a13c921f9d4a4bb0eac39512d54145d831c05ad798b8e8838a17201ca858e90b' '850918593993c1497ae8df0f68eead360bd8263f1d42f01a6a5ae55c99a585aa' '365e31ae082237d0cba38d8697850cce3745b3ca21ece612c5b9d3a2015d8864' 'cee46370821f963b0bf69a5c2edf33de3258cfb6e3862005f3e483bb90df704d')
check() { for i in 0 1 2 3 4 5 6;do [ -f "${files[$i]}" ] && [ ! -L "${files[$i]}" ] || return 1;printf '%s  %s\n' "${hashes[$i]}" "${files[$i]}" | sha256sum -c - || return 1;done; }
check
B=$(mktemp -d "$HOME/HMT-R89-RETIRED.XXXXXXXX")
export B
mkdir "$B/retired"
for i in 0 1;do cp -p "${files[$i]}" "$B/$i.original.php";cp -p "${files[$i]}" "$B/$i.php";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$c){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI '.substr($a,0,70));return str_replace($a,$c,$s);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/0.php';$s=file_get_contents($f);
$s=one($s,"        require_once __DIR__ . '/includes/zonguldak-candidate-catalog.php';\n",'');
$s=one($s,<<<'OLD'
        if ($city === 'zonguldak' && !$preview && !$custom_experience) { HMT_IP_Zonguldak_Candidate_Catalog_140::render($city, $key, $lang); }
OLD
,'        // Only verified shared business providers; retired research catalog is not rendered.');
if(strpos($s,'HMT_IP_Zonguldak_Candidate_Catalog_140')!==false||strpos($s,'zonguldak-candidate-catalog.php')!==false)exit(1);
save($f,$s);
$f=$b.'/1.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
add_action('wp_enqueue_scripts',function(){
    if (!function_exists('hmt_dc_card_action_target') || !hmt_dc_card_action_target()) return;
    wp_enqueue_style('hmt-dc-card-actions',plugins_url('assets/listing-card-actions.css',__FILE__),array(),HMT_DC_VERSION);
}, 1300);
OLD
,'// Retired legacy card stylesheet hook.');
if(strpos($s,'hmt_dc_card_action_target')!==false||strpos($s,"'includes/listing-card-actions.php'")!==false)exit(1);
save($f,$s);
echo "R89_ADAY_OK | ESKI_CAGRI_YOK\n";
PHP
for i in 0 1;do "$P" -l "$B/$i.php";done
check
for i in 0 1 2 3 4 5 6;do printf '%s|%s\n' "${files[$i]}" "${hashes[$i]}";done > "$B/manifest.txt"
rollback() {
 for i in 2 3 4 5 6;do n=$(basename "${files[$i]}");if [ -f "$B/retired/$n" ] && [ ! -e "${files[$i]}" ];then mv "$B/retired/$n" "${files[$i]}";fi;done
 for i in 0 1;do cp -p "$B/$i.original.php" "${files[$i]}";done
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM
for i in 0 1;do mv -f "$B/$i.php" "${files[$i]}";"$P" -l "${files[$i]}";done
for i in 2 3 4 5 6;do n=$(basename "${files[$i]}");[ ! -e "$B/retired/$n" ];mv "${files[$i]}" "$B/retired/$n";printf '%s  %s\n' "${hashes[$i]}" "$B/retired/$n" | sha256sum -c -;[ ! -e "${files[$i]}" ];done
trap - EXIT HUP INT TERM
sha256sum "${files[0]}" "${files[1]}"
echo "R89_OK | ARSIV=5 | YEDEK=$B"
)
