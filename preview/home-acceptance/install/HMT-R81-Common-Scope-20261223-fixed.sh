#!/usr/bin/env bash
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
[ "$(pwd -P)" = "$HOME/preview.hellomyturkiye.com" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
D="$PWD/wp-content/plugins"
paths=("$D/hmt-central-core/hmt-central-core.php" "$D/hmt-central-core/modules/integrated-pilot/includes/motion-city.php" "$D/hmt-zonguldak-home-refine/includes/home-fields.php" "$D/hmt-central-registry/hmt-central-registry.php")
hashes=('f583167b486a81a11c33872d4f63cc52fdd2714c1b4f68e70b1e45c3ef3b768a' '31a90e8982837d4f79d601d1e15b5f12d11ec5ef3666edf24944f2b3563005d5' '87c6d58185631718b03b6c0bc37d1d8731c9287ec1c016ba07fd6bd8843127cd' '737274d284fe83612518ea5509360ded404b315e6c25124f150b4b46b93b58d1')
B=$(mktemp -d "$HOME/HMT-R81-COMMON-SCOPE.XXXXXXXX")
export B
check() { for i in 0 1 2 3;do printf '%s  %s\n' "${hashes[$i]}" "${paths[$i]}" | sha256sum -c - || return 1;done; }
check
for i in 0 1 2 3;do cp -p "${paths[$i]}" "$B/$i.original.php";cp -p "${paths[$i]}" "$B/$i.php";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$b,$s);}
function range_replace($s,$a,$z,$new){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)throw new RuntimeException('BOLUM_ESLESMEDI');return substr_replace($s,$new."\n",$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/0.php';$s=file_get_contents($f);
$s=range_replace($s,"if (!function_exists('hmt_g15_root_ids'))","/** Current topic",<<<'NEW'
if (!function_exists('hmt_g15_root_ids')) { function hmt_g15_root_ids($city=null) {
    if($city===null){$scope=hmt_g15_target_scope(array(),null,false);$city=$scope['city']??'';}
    if(!is_string($city)||$city===''||!class_exists('HMT_Registry')||!HMT_Registry::province($city))return ['tr'=>0,'en'=>0];
    return ['tr'=>HMT_Registry::verified_page_id($city,'tr'),'en'=>HMT_Registry::verified_page_id($city,'en')];
} }
if (!function_exists('hmt_g15_hub_ids')) { function hmt_g15_hub_ids() { return HMT_Central_Core::page_pair('cities') + array('tr'=>0,'en'=>0); } }
if (!function_exists('hmt_g15_city')) { function hmt_g15_city() { $scope=hmt_g15_target_scope(array(),null,false);return $scope['city']??''; } }
NEW
);
$s=one($s,"        \$is_zonguldak = (\$city === 'zonguldak' && \$id === (int) hmt_g15_root_ids()[\$root_lang]);","        \$is_zonguldak = false; // compatibility only: every province follows the shared contract");
$s=one($s,'$is_shared = !$is_zonguldak && is_array($prov)','$is_shared = is_array($prov)');
$s=one($s,'if (!$is_zonguldak && !$is_shared) return null;','if (!$is_shared) return null;');
$s=one($s,"return \$scope !== null && \$scope['is_zonguldak'];","return \$scope !== null && \$scope['is_shared'];");
$s=range_replace($s,"if (!function_exists('hmt_g15_root_url'))","/**\n * Registry topic_routing_rules",<<<'NEW'
if (!function_exists('hmt_g15_root_url')) { function hmt_g15_root_url($lang=null, $city=null) {
    $lang=in_array($lang,['tr','en'],true)?$lang:hmt_g15_lang();
    $ids=hmt_g15_root_ids($city);$id=(int)($ids[$lang]??0);
    if($id>0&&get_post_status($id)==='publish'){$u=get_permalink($id);if(is_string($u)&&$u!=='')return $u;}
    return '';
} }
/** Canonical uses only the current site's verified province page. */
if (!function_exists('hmt_g15_canonical')) { function hmt_g15_canonical($topic,$lang=null,$city=null) {
    $root=hmt_g15_root_url($lang,$city);return $root!==''?add_query_arg('hmt_konu',sanitize_key($topic),$root):'';
} }
NEW
);
save($f,$s);
$start=strpos($s,"if (!function_exists('hmt_g15_root_ids'))");$end=strpos($s,"/**\n * Registry topic_routing_rules",$start);if($start===false||$end===false)exit(1);
save($b.'/scope-test.php',"<?php\n".substr($s,$start,$end-$start));
$f=$b.'/1.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
        $events_cover = $city === 'zonguldak' && $topic === 'events' && !$preview
            && function_exists('hmt_g15_is_target') && hmt_g15_is_target('events'); ?>
OLD
,<<<'NEW'
        $event_scope=$topic==='events'&&!$preview&&function_exists('hmt_g15_target_scope')?hmt_g15_target_scope('events',$lang):null;
        $events_cover=is_array($event_scope)&&($event_scope['city']??'')===$city; ?>
NEW
);
$s=one($s,"if (\$city === 'zonguldak' || (class_exists('HMT_Registry') && !empty(HMT_Registry::province(\$city)['homepage']['routes'])))","if (class_exists('HMT_Registry') && !empty(HMT_Registry::province(\$city)['homepage']['routes']))");
save($f,$s);
$f=$b.'/2.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
    if (function_exists('hmt_g15_root_ids') && (int)($prov['pages']['tr'] ?? 0)===(int)hmt_g15_root_ids()['tr'] && $tab!=='design') {
        echo '<p>Statik pilot içerik için mevcut ortak medya ve SEO kontrollerini kullanın. Yeni dil alanları Registry içerikli ana sayfalarda kullanılabilir.</p>';
        return;
    }
OLD
,'');
$s=one($s,"echo '<p>Anlatım sayısı '.(int)\$stories.' · Fotoğraflı anlatım '.(int)\$photos.' · En az 7 için eksik '.max(0,7-\$photos).'</p>';","\$minimum=max(1,min(20,(int)(\$view_home['presentation']['minimum_story_slots']??7)));\n        echo '<p>Anlatım sayısı '.(int)\$stories.' · Fotoğraflı anlatım '.(int)\$photos.' · En az '.\$minimum.' için eksik '.max(0,\$minimum-\$photos).'</p>';");
save($f,$s);
$f=$b.'/3.php';$s=file_get_contents($f);
$s=one($s,"HMT_Registry_Zonguldak_En_Images::register();","// Historical image audit data remains available; no host-specific output hooks.");
$s=range_replace($s,"add_action('wp', static function () {\n    if (!defined('HMT_REGISTRY_ZONGULDAK_PREVIEW')","// Legacy administration reports","// Province home decoration is owned by the shared renderer.");
save($f,$s);
echo "R81_ADAY_OK\n";
PHP
for i in 0 1 2 3;do "$P" -l "$B/$i.php";done
"$P" <<'PHP'
<?php
function is_admin(){return false;}function is_preview(){return false;}function is_singular($x){return $x==='page';}
function get_queried_object_id(){return $GLOBALS['scope']['id']??0;}
function get_post_status($id){return isset($GLOBALS['pages'][$id])?'publish':false;}
function get_post_field($key,$id){$p=$GLOBALS['pages'][$id]??[];return $key==='post_password'?'':($key==='post_parent'?($p['lang']==='tr'?10:20):($p['city']??''));}
function pll_get_post_language($id,$f){return $GLOBALS['pages'][$id]['lang']??'';}
function pll_get_post($id,$l){$c=$GLOBALS['pages'][$id]['city']??'';return $GLOBALS['ids'][$c][$l]??0;}
function sanitize_title($s){return strtolower($s);}function sanitize_key($s){return strtolower($s);}function wp_unslash($s){return $s;}function absint($v){return abs((int)$v);}
function hmt_verified_guide_request(){return $GLOBALS['scope']??null;}
function get_permalink($id){return $GLOBALS['host'].'/'.$id;}
function add_query_arg($k,$v,$u){return $u.'?'.$k.'='.$v;}
class HMT_Central_Core{public static function page_pair($r){return ['tr'=>10,'en'=>20];}}
class HMT_Registry{
 public static function province($c){return $GLOBALS['catalog']['provinces'][$c]??null;}
 public static function capability($c,$k){return (bool)self::province($c);}
 public static function verified_page_id($c,$l){return $GLOBALS['ids'][$c][$l]??0;}
 public static function translation_id($c,$l){return self::verified_page_id($c,$l);}
}
$GLOBALS['catalog']=json_decode(file_get_contents('wp-content/plugins/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR);
$i=100;foreach(array_keys($GLOBALS['catalog']['provinces']) as $c)foreach(['tr','en'] as $l){$GLOBALS['ids'][$c][$l]=++$i;$GLOBALS['pages'][$i]=['city'=>$c,'lang'=>$l];}
require getenv('B').'/scope-test.php';
$n=0;foreach(['https://site-one.example','https://site-two.example'] as $host){$GLOBALS['host']=$host;
 foreach($GLOBALS['ids'] as $c=>$pair)foreach($pair as $l=>$id){
  $GLOBALS['scope']=['id'=>$id,'city'=>$c,'lang'=>$l,'topic'=>'events','physical'=>false];$_GET=['hmt_konu'=>'events'];
  $s=hmt_g15_target_scope('events',$l);
  if(!$s||$s['city']!==$c||!$s['is_shared']||$s['is_zonguldak']||!hmt_g15_is_target('events',$l)||hmt_g15_is_target('sports',$l)||hmt_g15_root_url($l)!==$host.'/'.$id)exit(1);
  $_GET=[];$GLOBALS['scope']['topic']='';if(!hmt_g15_target_scope([],null,false)||hmt_g15_target_scope())exit(1);$n++;
 }
}
$GLOBALS['scope']=null;$_GET=[];if(hmt_g15_current_city()!==''||hmt_g15_root_url('tr')!==''||hmt_g15_root_url('tr','invalid')!=='')exit(1);
if($n!==324)exit(1);
echo "R81_TEST_OK | IL_DIL_HOST=$n | KAPSAM_DISI_RED_OK\n";
PHP
check
rollback() { for i in 0 1 2 3;do cp -p "$B/$i.original.php" "${paths[$i]}";done; }
trap rollback EXIT
for i in 0 1 2 3;do mv -f "$B/$i.php" "${paths[$i]}";"$P" -l "${paths[$i]}";sha256sum "${paths[$i]}";done
trap - EXIT
echo "R81_OK | YEDEK=$B"
)
