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
$h='https://preview.hellomyturkiye.com';if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
$s=@unserialize((string)$o('hmt_asistan_sohbet_010'),['allowed_classes'=>false]);if(!is_array($s)||empty($s['enabled'])||!empty($s['ai_enabled']))exit(1);
echo "PREVIEW OK | HARICI_AI_KAPALI\n";
PHP
D="$PWD/wp-content/plugins"
files=("$D/hmt-asistan-sohbet/hmt-asistan-sohbet.php" "$D/hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php" "$D/hmt-shared-design-shell/includes/home.php")
hashes=('410e56ce76a40d5f4a178dd52af2b4b552b43d3409d8c5a73b4abf90b98c8fb2' '66135d7dd6124d987fcef0ddc86f801ba276308171c9ad51f2cba649ae0110b0' '57e4e81f3a17f33e038703d2d1c68ae05c408b7bbfdb46535afdf8a221826eec')
B=$(mktemp -d "$HOME/HMT-R86-ASSISTANT-REPLY.XXXXXXXX")
export B
check() { for i in 0 1 2;do printf '%s  %s\n' "${hashes[$i]}" "${files[$i]}" | sha256sum -c - || return 1;done; }
check
for i in 0 1 2;do cp -p "${files[$i]}" "$B/$i.original.php";cp -p "${files[$i]}" "$B/$i.php";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI '.substr($a,0,55));return str_replace($a,$b,$s);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/0.php';$s=file_get_contents($f);
// d9105150f306f884328aa1acc37c619f0b847678 / ASISTAN/GOREV-01-V4/EN-BAGLAM-ADAYI.patch
$s=one($s,' static function resolve_pending_service($message,$history,$ctx,$past_date=false){
  if(self::service_intent($message)!==null)return null;', ' static function resolve_pending_service($message,$history,$ctx,$past_date=false){
  if(self::service_intent($message)!==null||self::wants_business_details($message))return null;');
$s=one($s,"const r=await fetch(HMTChatConfig.endpoint,{method:'POST',credentials:'omit',","const endpoint=new URL(HMTChatConfig.endpoint,location.origin);if(endpoint.origin!==location.origin)throw new Error('origin');const r=await fetch(endpoint.href,{method:'POST',credentials:'same-origin',");
$s=one($s,"if(!\$items&&!\$listings)foreach(array_slice((array)(\$data['records']??[]),0,3)","if(!\$items&&(!\$listings||\$topic==='places'))foreach(array_slice((array)(\$data['records']??[]),0,3)");
$s=one($s,"'answer'=>\$listings?implode(\"\\n\",\$listings):implode(\"\\n\\n\",\$items)","'answer'=>(\$listings&&(\$topic!=='places'||!\$items))?implode(\"\\n\",\$listings):implode(\"\\n\\n\",\$items)");
$s=one($s,"load();render();for(const m of messages)msg(m.text,m.user,m.url,m.lang,false,m.booking);})();","load();render();for(const m of messages)msg(m.text,m.user,m.url,m.lang,false,m.booking);root.dataset.hmtChatReady='1';document.dispatchEvent(new Event('hmt-chat-ready'));})();");
$s=one($s,"'0.2.4-portable',true","'0.2.5-portable',true");
save($f,$s);
$f=$b.'/1.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
        if(!function_exists('hmt_places_shared_data'))return [];
        $d=hmt_places_shared_data($city);
OLD
,<<<'NEW'
        if(!preg_match('/\A[a-z0-9-]+\z/D',$city)||!in_array($lang,['tr','en'],true)||!HMT_Registry::province($city))return [];
        $d=function_exists('hmt_places_shared_data')?hmt_places_shared_data($city):[];
        if(!$d){
            $path=WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/data/places/'.$city.'.json';
            $d=is_readable($path)&&filesize($path)<=1048576?json_decode(file_get_contents($path),true):[];
            if(class_exists('HMT_Registry_Transfer'))$d=HMT_Registry_Transfer::read_payload('places',$city,$d);
        }
NEW
);
$s=one($s,<<<'OLD'
            $source=$r['source']??null;if(!is_string($source)||!filter_var($source,FILTER_VALIDATE_URL)||wp_parse_url($source,PHP_URL_SCHEME)!=='https')continue;
OLD
,<<<'NEW'
            $sources=array_merge((array)($r['source_urls']??[]),[$r['source']??null,$r['admission_url']??null]);$verified=false;
            foreach($sources as $source){if(!is_string($source)||!filter_var($source,FILTER_VALIDATE_URL))continue;$u=wp_parse_url($source);if(($u['scheme']??'')==='https'&&!empty($u['host'])&&!isset($u['user'])&&!isset($u['pass'])){$verified=true;break;}}
            if(!$verified)continue;
NEW
);
save($f,$s);
$i=strpos($s,'    private static function central_places(');$j=strpos($s,'    public static function local_reply_data(',$i);if($i===false||$j===false)exit(1);
$test="<?php\nclass R86_Places {\n".substr($s,$i,$j-$i)."\npublic static function run(\$city,\$lang){return self::central_places(\$city,\$lang);}private static function txt(\$v,\$n){return trim(strip_tags((string)\$v));}\n}";
save($b.'/places-test.php',$test);
$f=$b.'/2.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
        if (!launch || !panel || !form || !input) return;
        const field = entry.querySelector('#hmt-home-question');
OLD
,<<<'NEW'
        const root = document.getElementById('hmt-chat-root');
        if (!launch || !panel || !form || !input || !root || root.dataset.hmtChatReady !== '1' || entry.dataset.hmtAssistantBound === '1') return;
        const field = entry.querySelector('#hmt-home-question');
        if (!field || !entry.querySelector('form')) return;
        entry.dataset.hmtAssistantBound = '1';
NEW
);
$s=one($s,"    window.addEventListener('load', setup, { once: true });","    document.addEventListener('hmt-chat-ready', setup);\n    window.addEventListener('load', setup, { once: true });\n    if (document.readyState !== 'loading') setup();\n    else document.addEventListener('DOMContentLoaded', setup, { once: true });");
save($f,$s);
echo "R86_ADAY_OK | AYNI_SITE_OTURUMU | KAYNAK_ALANLARI | GOMULU_ALAN_BAGLANTISI | EN_BAGLAM\n";
PHP
for i in 0 1 2;do "$P" -l "$B/$i.php";done
"$P" -l "$B/places-test.php"
"$P" <<'PHP'
<?php
define('WP_PLUGIN_DIR',getcwd().'/wp-content/plugins');
function wp_parse_url($v){return parse_url($v);}
class HMT_Registry{public static function province($c){return in_array($c,['duzce','bartin','bolu'],true)?['tr'=>$c]:null;}}
require getenv('B').'/places-test.php';
$n=0;
foreach(['duzce','bartin','bolu'] as $city)foreach(['tr','en'] as $lang){
 $records=R86_Places::run($city,$lang);
 if(!$records||count($records)>20)exit(1);
 echo "$city $lang | DOGRULANMIS_KAYIT=".count($records).' | ILK='.$records[0]['title']."\n";$n++;
}
if($n!==6||R86_Places::run('invalid','tr'))exit(1);
echo "R86_TEST_OK | IL_DIL=6/6 | HARICI_CAGRI_YOK\n";
PHP
check
rollback() { for i in 0 1 2;do cp -p "$B/$i.original.php" "${files[$i]}";done; }
trap rollback EXIT
for i in 0 1 2;do mv -f "$B/$i.php" "${files[$i]}";"$P" -l "${files[$i]}";sha256sum "${files[$i]}";done
trap - EXIT
echo "R86_OK | YEDEK=$B"
)
