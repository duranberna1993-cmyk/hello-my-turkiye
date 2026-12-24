#!/usr/bin/env bash
set -eu
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ] || exit 1
F="$PWD/wp-content/mu-plugins/hmt-public-search-index.php"
[ ! -e "$F" ] && [ ! -L "$F" ] || { echo 'EXISTING_PLUGIN';exit 1; }
B=$(mktemp -d "$HOME/HMT-LIVE-SEO.XXXXXXXX")
export B MODE
cat > "$B/candidate.php" <<'HMT_PLUGIN'
<?php
/**
 * Plugin Name: HMT Shared Public Search Index
 * Description: Central content readiness and WordPress sitemap integration, deployment independent.
 */
if (!defined('ABSPATH')) exit;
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
add_filter('wp_robots',static function($robots){
    if (!array_key_exists('hmt_konu',$_GET)) return $robots;
    $s=function_exists('hmt_verified_guide_request')?hmt_verified_guide_request():null;
    if (!$s || !$s['topic'] || !hmt_search_ready($s['city'],$s['topic'],$s['lang'])) {
        unset($robots['index']);$robots['noindex']=true;
    }
    return $robots;
},PHP_INT_MAX);
function hmt_search_index_city(string $city): array {
    $out=[];
    foreach(['tr','en'] as $l){
        $out[$l]=[];
        foreach(HMT_Registry_Topic_SEO::topics($city,$l) as $key=>$label){
            if($key==='home')continue;
            $topic=HMT_Registry_Topic_SEO::public_topic($key);
            if(hmt_search_ready($city,$topic,$l))$out[$l][$topic]=true;
        }
    }
    return $out;
}
function hmt_search_index_update(string $city,string $topic): void {
    if (!class_exists('HMT_Registry') || !HMT_Registry::province($city)) return;
    $data=get_option('hmt_public_topic_sitemap_v1',[]);
    if(!is_array($data))$data=[];
    $changed=false;
    foreach(['tr','en'] as $l){
        $public=HMT_Registry_Topic_SEO::public_topic($topic);
        $ready=hmt_search_ready($city,$public,$l);
        $present=!empty($data[$city][$l][$public]);
        if($ready===$present)continue;
        if($ready)$data[$city][$l][$public]=true;
        else unset($data[$city][$l][$public]);
        $changed=true;
    }
    if($changed)update_option('hmt_public_topic_sitemap_v1',$data,false);
}
function hmt_search_index_transfer($option): void {
    if (!is_string($option) || !preg_match('~^hmt_registry_transfer_([a-z_]+)_([a-z0-9-]+)$~D',$option,$m))return;
    hmt_search_index_update($m[2],$m[1]);
}
add_action('added_option','hmt_search_index_transfer',30,1);
add_action('updated_option','hmt_search_index_transfer',30,1);
add_action('deleted_option','hmt_search_index_transfer',30,1);
function hmt_search_index_urls(): array {
    $data=get_option('hmt_public_topic_sitemap_v1',[]);$out=[];
    if(!is_array($data)||!class_exists('HMT_Registry'))return $out;
    ksort($data);
    foreach($data as $c=>$langs){
        if(!is_string($c)||!is_array($langs))continue;
        foreach(['tr','en'] as $l){
            $topics=$langs[$l]??[];if(!$topics||!is_array($topics))continue;
            $id=HMT_Registry::verified_page_id($c,$l);
            if(!$id||get_post_status($id)!=='publish'||!HMT_Registry::translation_id($c,$l))continue;
            $root=get_permalink($id);
            if(!$root||wp_parse_url($root,PHP_URL_HOST)!==wp_parse_url(home_url('/'),PHP_URL_HOST))continue;
            ksort($topics);
            foreach($topics as $t=>$ok)if($ok===true&&preg_match('~^[a-z_]+$~D',$t))$out[]=['loc'=>add_query_arg('hmt_konu',$t,$root)];
        }
    }
    return $out;
}
add_action('wp_sitemaps_init',static function($server){
    if(!class_exists('WP_Sitemaps_Provider'))return;
    $provider=new class extends WP_Sitemaps_Provider {
        public function __construct(){ $this->name='hmttopics';$this->object_type='hmttopics'; }
        public function get_url_list($page_num,$object_subtype=''){return array_slice(hmt_search_index_urls(),max(0,((int)$page_num-1)*150),150);}
        public function get_max_num_pages($object_subtype=''){return (int)ceil(count(hmt_search_index_urls())/150);}
    };
    $server->registry->add_provider('hmttopics',$provider);
});
add_filter('wp_sitemaps_add_provider',static function($provider,$name){
    return in_array($name,['users','taxonomies'],true)?false:$provider;
},10,2);
add_filter('wp_sitemaps_post_types',static function($types){return array_intersect_key($types,array_flip(['page','at_biz_dir']));});
add_filter('wp_sitemaps_posts_query_args',static function($args,$type){
    $args['lang']='';$args['has_password']=false;
    if($type!=='page'||!class_exists('HMT_Registry')||!class_exists('HMT_Central_Core'))return $args;
    $ids=[];
    foreach(HMT_Registry::catalog()['provinces']??[] as $city=>$p)foreach(['tr','en'] as $l){$id=HMT_Registry::verified_page_id($city,$l);if($id)$ids[]=$id;}
    foreach(['home','cities','about','contact','privacy','cookie','terms'] as $role)foreach(['tr','en'] as $l){$id=HMT_Central_Core::page_id($role,$l);if($id)$ids[]=$id;}
    $args['post__in']=array_values(array_unique($ids))?:[0];
    return $args;
},10,2);
add_filter('pre_get_document_title',static function($title){
    if(!class_exists('HMT_Central_Core')||!is_page())return $title;
    $id=(int)get_queried_object_id();
    if($id===(int)HMT_Central_Core::page_id('home','tr'))return 'Türkiye Gezi Rehberi | Hello My Türkiye';
    if($id===(int)HMT_Central_Core::page_id('home','en'))return 'Türkiye Travel Guide | Hello My Türkiye';
    return $title;
},PHP_INT_MAX);
HMT_PLUGIN
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" -l "$B/candidate.php"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||(string)get_option('blog_public')!=='0')exit(1);
if(get_option('hmt_public_topic_sitemap_v1',null)!==null)exit(1);
require getenv('B').'/candidate.php';
$cases=[['duzce','places','tr',true],['duzce','restaurants','tr',true],['duzce','accommodation','tr',true],['bolu','shopping','en',true],['bolu','history','en',true],['zonguldak','health','tr',true],['ankara','restaurants','tr',false]];
foreach($cases as [$c,$t,$l,$expected]){if(hmt_search_ready($c,$t,$l)!==$expected){echo "TEST_HATA $c $t $l\n";exit(1);}}
echo "R95_HAZIRLIK_OK | 7/7\n";
$seed=[];$deadline=microtime(true)+35;
foreach(['duzce','bolu','zonguldak','bartin'] as $city){
 if(microtime(true)>$deadline){echo 'BUTCE_DURDURULDU';exit(1);}
 $seed[$city]=hmt_search_index_city($city);
 echo $city.' | TR='.count($seed[$city]['tr']).' | EN='.count($seed[$city]['en'])."\n";
}
$j=json_encode($seed,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$f=getenv('B').'/seed.json';
if(file_put_contents($f,$j)!==strlen($j)||!chmod($f,0600))exit(1);
$n=0;foreach($seed as $v)$n+=count($v['tr'])+count($v['en']);
if($n<7||$n>220)exit(1);
if(getenv('MODE')==='--apply'){
 if(!add_option('hmt_public_topic_sitemap_v1',$seed,'',false)||get_option('hmt_public_topic_sitemap_v1')!==$seed)exit(1);
}
echo 'R95_TOPIC_INDEX | URL='.$n.' | ILK_VERI=4 | GOOGLE_HENUZ_KAPALI'."\n";
PHP
if [ "$MODE" = --check ];then echo "R95_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI";exit 0;fi
[ ! -e "$F" ] && [ ! -L "$F" ] || exit 1
chmod 0644 "$B/candidate.php"
mv "$B/candidate.php" "$F"
"$P" -l "$F"
echo "R95_OK | YEDEK=$B | INDEX_KAPALI"
