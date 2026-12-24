#!/usr/bin/env bash
set -eu
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ] || exit 1
F="$PWD/wp-content/mu-plugins/hmt-public-search-index.php"
T="$PWD/wp-content/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php"
B=$(mktemp -d "$HOME/HMT-LIVE-READY.XXXXXXXX")
export B
P=/opt/cpanel/ea-php83/root/usr/bin/php
for f in "$F" "$T";do [ -f "$f" ] && [ ! -L "$f" ] || exit 1;done
cp -p "$F" "$B/original-seo.php";cp -p "$T" "$B/original-transport.php"
cp -p "$F" "$B/candidate-seo.php";cp -p "$T" "$B/candidate-transport.php"
cat > "$B/old-ready.txt" <<'OLD_READY'
function hmt_search_ready(string $city,string $topic,string $lang): bool {
    if (!class_exists('HMT_Registry') || !class_exists('HMT_Registry_Topic_SEO')
        || !class_exists('HMT_Integrated_Pilot_020') || !in_array($lang,['tr','en'],true)) return false;
    $p=HMT_Registry::province($city);
    $id=HMT_Registry::verified_page_id($city,$lang);
    if (!$p || !$id || !HMT_Registry::translation_id($city,$lang)
        || get_post_status($id)!=='publish' || get_post_field('post_password',$id)!=='') return false;
    $key=HMT_Registry_Topic_SEO::seo_key($city,$topic,$lang);
    if (!$key || $key==='home') return false;
    if ($key==='shopping') {
        if (!function_exists('hmt_dc_shop_published') || !hmt_dc_shop_published($city,$lang)
            || !function_exists('hmt_dc_shop_data')) return false;
        $d=hmt_dc_shop_data($city,$lang,$p[$lang]??$city,$p['tr']??$city);
        if (!is_array($d) || empty($d['hero']['title'])) return false;
        foreach ((array)($d['chapters']??[]) as $ch) if (is_array($ch) && !empty($ch['items'])) return true;
        return false;
    }
    $d=null;
    if ($key==='holiday_planner' && function_exists('hmtzhb_bridge_content')) {
        $d=hmtzhb_bridge_content(null,$city,$key,$lang);
    } elseif(in_array($key,['health','pharmacies','medical','dentistry','opticians','hearing_aids','private_clinics','psychology'],true)
       && is_callable(['HMT_IP_Health_Guide','data'])) {
        $d=HMT_IP_Health_Guide::data($city,$key,$lang);
    }
    if (!$d) $d=apply_filters('hmt_bridge_content',null,$city,$key,$lang);
    return HMT_Integrated_Pilot_020::matches_requested_scope($d,$city,$key,$lang)
        && HMT_Integrated_Pilot_020::is_publicly_verified($d)
        && is_string($d['content']??null) && trim(wp_strip_all_tags($d['content']))!=='';
}
OLD_READY
cat > "$B/new-ready.txt" <<'NEW_READY'
function hmt_search_ready(string $city,string $topic,string $lang): bool {
    if (!class_exists('HMT_Registry') || !class_exists('HMT_Registry_Topic_SEO')
        || !class_exists('HMT_Integrated_Pilot_020') || !in_array($lang,['tr','en'],true)) return false;
    $p=HMT_Registry::province($city);
    $id=HMT_Registry::verified_page_id($city,$lang);
    if (!$p || !$id || !HMT_Registry::translation_id($city,$lang)
        || get_post_status($id)!=='publish' || get_post_field('post_password',$id)!=='') return false;
    $key=HMT_Registry_Topic_SEO::seo_key($city,$topic,$lang);
    if (!$key || $key==='home') return false;
    if ($key==='places' && function_exists('hmt_places_shared_data')) {
        $v=hmt_places_shared_data($city);
        if(is_array($v)&&($v['schema']??'')==='hmt-places-city-v1'&&($v['province']??'')===$city){
            foreach((array)($v['records']??[]) as $r){
                if(!is_array($r)||empty($r['name'])||!preg_match('~^[a-zA-Z0-9-]+$~D',(string)($r['id']??'')))continue;
                if(trim((string)($r['description_'.$lang]??''))!=='')return true;
            }
        }
    }
    if ($key==='transport' && is_callable(['HMT_Transport_Beach_Parity','profile_ready'])
        && HMT_Transport_Beach_Parity::profile_ready($city,$lang)) return true;
    if ($key==='education' && function_exists('hmtedu2_load_city_json') && function_exists('hmt_dc_enabled') && hmt_dc_enabled()) {
        $v=hmtedu2_load_city_json($city);
        if(is_array($v)&&($v['province']??$city)===$city&&is_array($v[$lang]['sections']??null)&&!empty($v[$lang]['sections']))return true;
    }
    if ($key==='shopping' && function_exists('hmt_dc_enabled') && hmt_dc_enabled() && function_exists('hmt_dc_shop_data')) {
        $v=hmt_dc_shop_data($city,$lang,$p[$lang]??$city,$p['tr']??$city);
        if(is_array($v)&&($v['province']??'')===$city&&($v['language']??$lang)===$lang&&empty($v['empty_guide'])&&!empty($v['hero']['title'])){
            foreach((array)($v['chapters']??[]) as $ch)if(is_array($ch)&&(!empty($ch['items'])||!empty($ch['paragraphs'])))return true;
        }
    }
    $d=null;
    if ($key==='holiday_planner' && function_exists('hmtzhb_bridge_content')) {
        $d=hmtzhb_bridge_content(null,$city,$key,$lang);
    } elseif(in_array($key,['health','pharmacies','medical','dentistry','opticians','hearing_aids','private_clinics','psychology'],true)
       && is_callable(['HMT_IP_Health_Guide','data'])) {
        $d=HMT_IP_Health_Guide::data($city,$key,$lang);
    }
    if (!$d) $d=apply_filters('hmt_bridge_content',null,$city,$key,$lang);
    return HMT_Integrated_Pilot_020::matches_requested_scope($d,$city,$key,$lang)
        && HMT_Integrated_Pilot_020::is_publicly_verified($d)
        && is_string($d['content']??null) && trim(wp_strip_all_tags($d['content']))!=='';
}
NEW_READY
cat > "$B/test.php" <<'TEST_PHP'
<?php
function hmt_r98_test_transport($city,$lang){$m=new ReflectionMethod('HMT_Transport_Beach_Parity','profile');return (bool)$m->invoke(null,$city,$lang);}
function hmt_search_ready_candidate(string $city,string $topic,string $lang): bool {
    if (!class_exists('HMT_Registry') || !class_exists('HMT_Registry_Topic_SEO')
        || !class_exists('HMT_Integrated_Pilot_020') || !in_array($lang,['tr','en'],true)) return false;
    $p=HMT_Registry::province($city);
    $id=HMT_Registry::verified_page_id($city,$lang);
    if (!$p || !$id || !HMT_Registry::translation_id($city,$lang)
        || get_post_status($id)!=='publish' || get_post_field('post_password',$id)!=='') return false;
    $key=HMT_Registry_Topic_SEO::seo_key($city,$topic,$lang);
    if (!$key || $key==='home') return false;
    if ($key==='places' && function_exists('hmt_places_shared_data')) {
        $v=hmt_places_shared_data($city);
        if(is_array($v)&&($v['schema']??'')==='hmt-places-city-v1'&&($v['province']??'')===$city){
            foreach((array)($v['records']??[]) as $r){
                if(!is_array($r)||empty($r['name'])||!preg_match('~^[a-zA-Z0-9-]+$~D',(string)($r['id']??'')))continue;
                if(trim((string)($r['description_'.$lang]??''))!=='')return true;
            }
        }
    }
    if ($key==='transport' && function_exists('hmt_r98_test_transport')
        && hmt_r98_test_transport($city,$lang)) return true;
    if ($key==='education' && function_exists('hmtedu2_load_city_json') && function_exists('hmt_dc_enabled') && hmt_dc_enabled()) {
        $v=hmtedu2_load_city_json($city);
        if(is_array($v)&&($v['province']??$city)===$city&&is_array($v[$lang]['sections']??null)&&!empty($v[$lang]['sections']))return true;
    }
    if ($key==='shopping' && function_exists('hmt_dc_enabled') && hmt_dc_enabled() && function_exists('hmt_dc_shop_data')) {
        $v=hmt_dc_shop_data($city,$lang,$p[$lang]??$city,$p['tr']??$city);
        if(is_array($v)&&($v['province']??'')===$city&&($v['language']??$lang)===$lang&&empty($v['empty_guide'])&&!empty($v['hero']['title'])){
            foreach((array)($v['chapters']??[]) as $ch)if(is_array($ch)&&(!empty($ch['items'])||!empty($ch['paragraphs'])))return true;
        }
    }
    $d=null;
    if ($key==='holiday_planner' && function_exists('hmtzhb_bridge_content')) {
        $d=hmtzhb_bridge_content(null,$city,$key,$lang);
    } elseif(in_array($key,['health','pharmacies','medical','dentistry','opticians','hearing_aids','private_clinics','psychology'],true)
       && is_callable(['HMT_IP_Health_Guide','data'])) {
        $d=HMT_IP_Health_Guide::data($city,$key,$lang);
    }
    if (!$d) $d=apply_filters('hmt_bridge_content',null,$city,$key,$lang);
    return HMT_Integrated_Pilot_020::matches_requested_scope($d,$city,$key,$lang)
        && HMT_Integrated_Pilot_020::is_publicly_verified($d)
        && is_string($d['content']??null) && trim(wp_strip_all_tags($d['content']))!=='';
}
TEST_PHP
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$n){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$n,$s);}
$f=$b.'/candidate-seo.php';$s=file_get_contents($f);$s=one($s,file_get_contents($b.'/old-ready.txt'),file_get_contents($b.'/new-ready.txt'));if(file_put_contents($f,$s)!==strlen($s))exit(1);
$f=$b.'/candidate-transport.php';$s=file_get_contents($f);
$a=<<<'OLD'
    private static function current_profile(){ $s=self::scope();return $s?self::profile($s['city'],$s['lang']):array(); }
OLD;
$n=<<<'NEW'
    public static function profile_ready($city,$lang): bool { return (bool)self::profile($city,$lang); }
    private static function current_profile(){ $s=self::scope();return $s?self::profile($s['city'],$s['lang']):array(); }
NEW;
$s=one($s,$a,$n);
$a=<<<'OLD'
    public static function seo_canonical($old){$s=self::scope();return self::target()?($s['physical']?$s['url']:add_query_arg('hmt_konu','transport',$s['base'])):$old;}
OLD;
$n=<<<'NEW'
    public static function seo_canonical($old){$s=self::scope();return self::target()?($s['physical']?$s['url']:(function_exists('hmt_short_topic_url_from_root')?hmt_short_topic_url_from_root('transport',$s['base']):add_query_arg('hmt_konu','transport',$s['base']))):$old;}
NEW;
$s=one($s,$a,$n);if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R98_ADAY_OK\n";
PHP
"$P" -l "$B/candidate-seo.php";"$P" -l "$B/candidate-transport.php";"$P" -l "$B/test.php"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';if(DB_NAME!=='hellomyt_yeni'||!hmt_short_routes_enabled())exit(1);
require getenv('B').'/test.php';
$checks=[['bolu','places'],['bolu','transport'],['bolu','education'],['bartin','shopping'],['zonguldak','shopping']];$n=0;
foreach($checks as [$c,$t])foreach(['tr','en'] as $l){if(!hmt_search_ready_candidate($c,$t,$l)){echo "HAZIR_HATA $c $t $l\n";exit(1);}$n++;}
foreach(['places','shopping','education','transport','restaurants'] as $t){if(hmt_search_ready_candidate('ankara',$t,'tr')){echo "BOS_HATA ankara $t\n";exit(1);}$n++;}
echo "R98_TEST_OK | $n/15\n";
$before=get_option('hmt_public_topic_sitemap_v1',[]);if(!is_array($before)||count($before)>10)exit(1);$after=$before;
$deadline=microtime(true)+35;
foreach(array_keys($before) as $city){
 if(microtime(true)>$deadline)exit(1);
 foreach(['tr','en'] as $l){$ready=[];foreach(HMT_Registry_Topic_SEO::topics($city,$l) as $key=>$label){if($key==='home')continue;$t=HMT_Registry_Topic_SEO::public_topic($key);if(hmt_search_ready_candidate($city,$t,$l))$ready[$t]=true;}
 foreach($before[$city][$l]??[] as $t=>$ok)if($ok&&!isset($ready[$t])){echo "ESKI_HAZIR_KAYBI $city $t $l\n";exit(1);}
 $after[$city][$l]=$ready;echo "$city | $l | ".count($before[$city][$l]??[]).' -> '.count($ready)."\n";}
}
foreach(['old'=>$before,'new'=>$after] as $n=>$data){$j=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$f=getenv('B').'/'.$n.'-index.json';if(file_put_contents($f,$j)!==strlen($j))exit(1);}
echo "R98_INDEX_ADAY_OK\n";
PHP
if [ "$MODE" = --check ];then echo "R98_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI";exit 0;fi
[ "$(sha256sum "$F"|cut -d' ' -f1)" = "$(sha256sum "$B/original-seo.php"|cut -d' ' -f1)" ] || exit 1
[ "$(sha256sum "$T"|cut -d' ' -f1)" = "$(sha256sum "$B/original-transport.php"|cut -d' ' -f1)" ] || exit 1
rollback() {
 cp -p "$B/original-seo.php" "$B/restore-seo.php" && mv -f "$B/restore-seo.php" "$F"
 cp -p "$B/original-transport.php" "$B/restore-transport.php" && mv -f "$B/restore-transport.php" "$T"
 "$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';if(DB_NAME==='hellomyt_yeni')update_option('hmt_public_topic_sitemap_v1',json_decode(file_get_contents(getenv('B').'/old-index.json'),true,512,JSON_THROW_ON_ERROR),false);
PHP
}
trap rollback EXIT
mv -f "$B/candidate-seo.php" "$F"
mv -f "$B/candidate-transport.php" "$T"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!hmt_short_routes_enabled()||!HMT_Transport_Beach_Parity::profile_ready('bolu','tr'))exit(1);
$b=getenv('B');$old=json_decode(file_get_contents($b.'/old-index.json'),true,512,JSON_THROW_ON_ERROR);$new=json_decode(file_get_contents($b.'/new-index.json'),true,512,JSON_THROW_ON_ERROR);
if(get_option('hmt_public_topic_sitemap_v1')!==$old)exit(1);
foreach([['bolu','places'],['bolu','transport'],['bolu','education'],['bartin','shopping'],['zonguldak','shopping']] as [$c,$t])foreach(['tr','en'] as $l)if(!hmt_search_ready($c,$t,$l))exit(1);
if(!update_option('hmt_public_topic_sitemap_v1',$new,false)||get_option('hmt_public_topic_sitemap_v1')!==$new)exit(1);
$urls=hmt_search_index_urls();foreach($urls as $x)if(str_contains($x['loc'],'hmt_konu='))exit(1);echo 'R98_SITEMAP_KISA='.count($urls)."\n";
PHP
trap - EXIT
echo "R98_OK | YEDEK=$B"
