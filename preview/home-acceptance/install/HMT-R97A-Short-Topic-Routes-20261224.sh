#!/usr/bin/env bash
set -eu
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ] || exit 1
F="$PWD/wp-content/mu-plugins/hmt-shared-short-routes.php"
[ ! -e "$F" ] && [ ! -L "$F" ] || { echo 'EXISTING_PLUGIN';exit 1; }
B=$(mktemp -d "$HOME/HMT-LIVE-SHORT-ROUTES.XXXXXXXX")
export B MODE
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name='home'")!=='https://hellomyturkiye.com')exit(1);
echo "CANLI_OK\n";
PHP
files=(
 "wp-content/plugins/hmt-central-core/includes/hmt-route-policy.php"
 "wp-content/plugins/hmt-central-core/hmt-central-core.php"
 "wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php"
 "wp-content/plugins/hmt-central-registry/includes/class-hmt-guide-navigation.php"
 "wp-content/plugins/hmt-central-registry/includes/class-hmt-topic-seo.php"
 "wp-content/mu-plugins/hmt-public-search-index.php"
)
mkdir "$B/original" "$B/candidate"
for i in "${!files[@]}";do [ -f "${files[i]}" ] && [ ! -L "${files[i]}" ] || exit 1;cp -p "${files[i]}" "$B/original/$i.php";cp -p "${files[i]}" "$B/candidate/$i.php";done
cat > "$B/short.php" <<'HMT_PLUGIN'
<?php
/**
 * Plugin Name: HMT Shared Short Topic Routes
 * Description: One bilingual route vocabulary for all verified provinces.
 */
if (!defined('ABSPATH')) exit;
function hmt_short_route_table(): array {
    return [
        'places'=>['gezilecek-yerler','places-to-visit'],
        'holiday_planner'=>['tatil-planlayici','trip-planner'],
        'events'=>['etkinlik-deneyimler','events-experiences'],
        'restaurants'=>['restoranlar','restaurants'],
        'accommodation'=>['konaklama','accommodation'],
        'beaches'=>['deniz-plajlar','beaches'],
        'transport'=>['ulasim','transportation'],
        'history'=>['tarih-kultur','history-culture'],
        'shopping'=>['alisveris','shopping'],
        'education'=>['egitim','education'],
        'health'=>['saglik','health-guide'],
        'economy'=>['ekonomi-osb','economy-industrial-zones'],
        'municipality'=>['belediyecilik-projeler','municipality-projects'],
        'sports'=>['spor','sports'],
        'about'=>['hakkinda','about'],
        'medical'=>['medikal','medical'],
        'pharmacies'=>['eczaneler','pharmacies'],
        'private_clinics'=>['ozel-klinikler','private-clinics'],
        'psychology'=>['psikoloji','psychology'],
        'opticians'=>['optikler','opticians'],
        'hearing_aids'=>['isitme-cihazlari','hearing-aids'],
        'dentistry'=>['dis-sagligi','dental-health'],
    ];
}
function hmt_short_routes_enabled(): bool { return (string)get_option('hmt_short_routes_enabled','0')==='1'; }
function hmt_short_slugs(string $city,string $lang): array {
    $out=[];$i=$lang==='en'?1:0;
    foreach(hmt_short_route_table() as $t=>$pair)$out[$t]=$pair[$i];
    $rules=class_exists('HMT_Registry')?(HMT_Registry::catalog()['topic_routing_rules']??[]):[];
    if(!empty($rules['coastal_provinces'])&&!in_array($city,$rules['coastal_provinces'],true))
        $out['beaches']=$lang==='en'?'nature-water-routes':'doga-ve-su-rotalari';
    return $out;
}
function hmt_short_relative_path($url): string {
    $p=wp_parse_url((string)$url,PHP_URL_PATH);
    $base=rtrim((string)wp_parse_url(home_url('/'),PHP_URL_PATH),'/');
    if(!is_string($p)||($base!==''&&$p!==$base&&!str_starts_with($p,$base.'/')))return '';
    return $base===''?$p:substr($p,strlen($base));
}
function hmt_short_topic_url(string $city,string $topic,string $lang): string {
    if(!class_exists('HMT_Registry') || !in_array($lang,['tr','en'],true) || !preg_match('~^[a-z0-9-]+$~D',$city))return '';
    if(!HMT_Registry::province($city)||!HMT_Registry::verified_page_id($city,$lang)||!HMT_Registry::translation_id($city,$lang))return '';
    if($topic==='nature_water_routes')$topic='beaches';
    $slug=hmt_short_slugs($city,$lang)[$topic]??'';
    return $slug!==''?home_url('/'.($lang==='en'?'en/':'').$city.'-'.$slug.'/'):'';
}
function hmt_short_parse($url): ?array {
    if(!class_exists('HMT_Registry'))return null;
    $p=hmt_short_relative_path($url);
    if(!preg_match('~^/(en/)?([a-z0-9-]+)/?$~D',$p,$m))return null;
    $lang=!empty($m[1])?'en':'tr';$i=$lang==='en'?1:0;$candidates=[];
    foreach(hmt_short_route_table() as $topic=>$pair)$candidates[$pair[$i]]=$topic;
    $candidates[$lang==='en'?'nature-water-routes':'doga-ve-su-rotalari']='beaches';
    uksort($candidates,static fn($a,$b)=>strlen($b)<=>strlen($a));
    foreach($candidates as $suffix=>$topic){
        if(!str_ends_with($m[2],'-'.$suffix))continue;
        $city=substr($m[2],0,-strlen($suffix)-1);
        $canonical=hmt_short_topic_url($city,$topic,$lang);
        if(!$canonical||rtrim(hmt_short_relative_path($canonical),'/')!==rtrim($p,'/'))continue;
        return ['city'=>$city,'topic'=>$topic,'lang'=>$lang,'root_id'=>HMT_Registry::verified_page_id($city,$lang),'canonical'=>$canonical];
    }
    return null;
}
function hmt_short_context(): ?array { return $GLOBALS['hmt_short_context']??null; }
function hmt_short_route_accepts(int $id,string $lang,string $topic,string $path): bool {
    $s=hmt_short_context();
    return $s && $s['root_id']===$id && $s['lang']===$lang && $s['topic']===$topic
       && rtrim(hmt_short_relative_path($s['canonical']),'/')===rtrim(hmt_short_relative_path($path),'/');
}
function hmt_short_topic_url_from_root($topic,$root): string {
    if(!is_string($root)||$root==='')return '';
    $fallback=add_query_arg('hmt_konu',$topic,$root);
    if(!hmt_short_routes_enabled()&&!hmt_short_context())return $fallback;
    if(wp_parse_url($root,PHP_URL_HOST)!==wp_parse_url(home_url('/'),PHP_URL_HOST))return $fallback;
    $p=hmt_short_relative_path($root);
    if(!preg_match('~^/(sehirler|en/cities)/([a-z0-9-]+)/?$~D',$p,$m))return $fallback;
    return hmt_short_topic_url($m[2],(string)$topic,$m[1]==='sehirler'?'tr':'en')?:$fallback;
}
add_action('parse_request',static function($wp){
    if(is_admin()||($_SERVER['REQUEST_METHOD']??'')!=='GET')return;
    foreach(['hmt_renderer_preview','hmt_renderer_city','hmt_renderer_topic','hmt_renderer_lang','preview','rest_route'] as $key)
        if(array_key_exists($key,$_GET))return;
    $s=hmt_short_parse($_SERVER['REQUEST_URI']??'');
    if(!$s)return;
    if(isset($_GET['hmt_konu'])&&$_GET['hmt_konu']!==$s['topic'])return;
    $id=(int)$s['root_id'];
    if(!$id||get_post_status($id)!=='publish'||get_post_field('post_password',$id)!==''
        ||!function_exists('pll_get_post_language')||pll_get_post_language($id,'slug')!==$s['lang'])return;
    $s['root_id']=$id;
    $GLOBALS['hmt_short_context']=$s;
    $_GET['hmt_konu']=$s['topic'];
    $wp->query_vars=['page_id'=>$id,'lang'=>$s['lang']];
},100);
add_filter('redirect_canonical',static fn($redirect)=>hmt_short_context()?false:$redirect,PHP_INT_MAX);
add_filter('wp_robots',static function($rules){
    if(hmt_short_context()&&!hmt_short_routes_enabled()){unset($rules['index']);$rules['noindex']=true;}
    return $rules;
},PHP_INT_MAX);
add_action('template_redirect',static function(){
    if(!hmt_short_routes_enabled()||($_SERVER['REQUEST_METHOD']??'')!=='GET')return;
    $s=hmt_short_context();
    if($s){
        $path=hmt_short_relative_path($_SERVER['REQUEST_URI']??'');
        if($path!==hmt_short_relative_path($s['canonical'])){wp_safe_redirect($s['canonical'],301,'HMT Short Route');exit;}
        return;
    }
    if(!isset($_GET['hmt_konu'])||!function_exists('hmt_verified_guide_request'))return;
    $s=hmt_verified_guide_request();
    if(!$s||!$s['topic']||!empty($s['physical']))return;
    $u=hmt_short_topic_url($s['city'],$s['topic'],$s['lang']);
    if($u){wp_safe_redirect($u,301,'HMT Short Route');exit;}
},-5);
HMT_PLUGIN
"$P" <<'PHP'
<?php
$json=<<<'JSON'
[{"i":0,"a":"    if (!$url || !is_string($path) || rtrim($path,'/')!==rtrim((string)wp_parse_url($url,PHP_URL_PATH),'/')) return null;","b":"    if (!$url || !is_string($path)) return null;\n    if (rtrim($path,'/')!==rtrim((string)wp_parse_url($url,PHP_URL_PATH),'/')\n        && (!function_exists('hmt_short_route_accepts') || !hmt_short_route_accepts($id,$lang,$topic,$path))) return null;","n":1},{"i":1,"a":"add_query_arg('hmt_konu',sanitize_key($topic),$root)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root(sanitize_key($topic),$root) : add_query_arg('hmt_konu',sanitize_key($topic),$root))","n":1},{"i":2,"a":"add_query_arg('hmt_konu', $route['topic'], get_permalink($route['root']))","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root($route['topic'],get_permalink($route['root'])) : add_query_arg('hmt_konu',$route['topic'],get_permalink($route['root'])))","n":1},{"i":2,"a":"add_query_arg('hmt_konu', $route['topic'], $url)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root($route['topic'],$url) : add_query_arg('hmt_konu',$route['topic'],$url))","n":1},{"i":2,"a":"add_query_arg('hmt_konu', 'health', get_permalink($root))","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root('health',get_permalink($root)) : add_query_arg('hmt_konu','health',get_permalink($root)))","n":1},{"i":2,"a":"add_query_arg('hmt_konu', $key, get_permalink($root))","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root($key,get_permalink($root)) : add_query_arg('hmt_konu',$key,get_permalink($root)))","n":2},{"i":3,"a":"add_query_arg('hmt_konu', $key, $base)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root($key,$base) : add_query_arg('hmt_konu',$key,$base))","n":2},{"i":4,"a":"add_query_arg('hmt_konu', self::public_topic($key), $root)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root(self::public_topic($key),$root) : add_query_arg('hmt_konu',self::public_topic($key),$root))","n":3},{"i":4,"a":"add_query_arg('hmt_konu','shopping',$url)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root('shopping',$url) : add_query_arg('hmt_konu','shopping',$url))","n":1},{"i":5,"a":"add_query_arg('hmt_konu',$t,$root)","b":"(function_exists('hmt_short_topic_url_from_root') ? hmt_short_topic_url_from_root($t,$root) : add_query_arg('hmt_konu',$t,$root))","n":1}]
JSON;
$patches=json_decode($json,true,512,JSON_THROW_ON_ERROR);
foreach($patches as $p){$f=getenv('B').'/candidate/'.$p['i'].'.php';$s=file_get_contents($f);if(substr_count($s,$p['a'])!==$p['n']){echo 'KAYNAK_ESLESMEDI | DOSYA='.$p['i'].' | ADET='.substr_count($s,$p['a'])."\n";exit(1);} $s=str_replace($p['a'],$p['b'],$s);if(file_put_contents($f,$s)!==strlen($s))exit(1);}
echo "R97A_ADAY_OK\n";
PHP
"$P" -l "$B/short.php"
for i in "${!files[@]}";do "$P" -l "$B/candidate/$i.php";done
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||(string)get_option('hmt_short_routes_enabled','0')!=='0')exit(1);
require getenv('B').'/short.php';
$seen=[];$n=0;
foreach(HMT_Registry::catalog()['provinces'] as $c=>$prov)foreach(['tr','en'] as $l)foreach(hmt_short_route_table() as $t=>$labels){$u=hmt_short_topic_url($c,$t,$l);if(!$u||isset($seen[$u])){echo "ROUTE_HATA $c $t $l\n";exit(1);} $seen[$u]=true;$n++;}
if($n!==3564)exit(1);
foreach([['duzce','places','tr','/duzce-gezilecek-yerler/'],['bolu','shopping','en','/en/bolu-shopping/'],['bolu','sports','tr','/bolu-spor/'],['ankara','restaurants','tr','/ankara-restoranlar/']] as [$c,$t,$l,$p]){$s=hmt_short_parse($p);if(!$s||$s['city']!==$c||$s['topic']!==$t||$s['lang']!==$l)exit(1);}
if(hmt_short_parse('/wrongcity-gezilecek-yerler/')!==null)exit(1);
echo "R97A_TEST_OK | URL=$n | ORNEK=4/4 | YANLIS_IL_RED_OK\n";
PHP
if [ "$MODE" = --check ];then echo "R97A_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI";exit 0;fi
for i in "${!files[@]}";do [ "$(sha256sum "${files[i]}" | cut -d' ' -f1)" = "$(sha256sum "$B/original/$i.php" | cut -d' ' -f1)" ] || exit 1;done
rollback() {
 for i in "${!files[@]}";do cp -p "$B/original/$i.php" "$B/restore-$i.php" && mv -f "$B/restore-$i.php" "${files[i]}";done
 if [ -f "$F" ];then mv "$F" "$B/short-failed.php";fi
}
trap rollback EXIT
chmod 0644 "$B/short.php"
mv "$B/short.php" "$F"
for i in "${!files[@]}";do mv -f "$B/candidate/$i.php" "${files[i]}";done
"$P" -l "$F"
for i in "${!files[@]}";do "$P" -l "${files[i]}";done
trap - EXIT
echo "R97A_OK | YEDEK=$B | SHORT_AKTIF_DEGIL"
