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
echo "PREVIEW OK\n";
PHP
D="$PWD/wp-content/plugins"
paths=("$D/hmt-central-core/modules/integrated-pilot/includes/motion-city.php" "$D/hmt-design-center/includes/shopping-source.php" "$D/hmt-central-registry/hmt-central-registry.php" "$D/hmt-central-registry/data/registry.json")
hashes=('daaa5064a119aa562446d9ce1b50e4e35a4c4a04716c329a9c4d2c4bb7384526' '4881fc3295acc6b597fcb9b771ddb54be4d780c0d5e7e9fb13e9abe838188f80' '2675d46cfa7c1bd6512f9ea4885b3264a5c499fc7ef22465a7784d28057987a9' '446fe98064e35deac48aa02ed19209e1b91da659c9d13c4444df8f1eed8d9f5e')
B=$(mktemp -d "$HOME/HMT-R84-PORTABLE-ADDRESSES.XXXXXXXX")
export B
check() { for i in 0 1 2 3;do printf '%s  %s\n' "${hashes[$i]}" "${paths[$i]}" | sha256sum -c - || return 1;done; }
check
for i in 0 1 2 3;do cp -p "${paths[$i]}" "$B/$i.original";cp -p "${paths[$i]}" "$B/$i";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$b,$s);}
function rr($s,$a,$z,$new){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)throw new RuntimeException('BOLUM_ESLESMEDI');return substr_replace($s,$new."\n",$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/0';$s=file_get_contents($f);
$s=one($s,"\$shared = \$city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability(\$city, 'renderer');","\$shared = class_exists('HMT_Registry') && HMT_Registry::capability(\$city, 'renderer');");
$s=one($s,"if ((\$city !== 'zonguldak' && !\$national && !\$shared) || !in_array(\$lang, array('tr', 'en'), true))","if ((! \$national && !\$shared) || !in_array(\$lang, array('tr', 'en'), true))");
$s=one($s,<<<'OLD'
        $hub = $en ? 1519 : 1738;
        $cities = get_post_status($hub) === 'publish' ? get_permalink($hub) : '';
OLD
,<<<'NEW'
        $hubs=class_exists('HMT_Central_Core')?HMT_Central_Core::page_pair('cities'):[];
        $hub=(int)($hubs[$lang]??0);
        $cities=$hub&&get_post_status($hub)==='publish'?get_permalink($hub):'';
NEW
);
$s=rr($s,'    private static function languages(','    public static function header(',<<<'NEW'
    private static function languages($city,$lang,$root=0,$topic='',$is_index=false) {
        if(!in_array($lang,['tr','en'],true)||!function_exists('pll_get_post')||!function_exists('pll_get_post_language')
           ||!class_exists('HMT_Central_Core')||!class_exists('HMT_Registry'))return;
        $is_home=$is_index&&$root&&class_exists('HMT_Shell_Home')&&HMT_Shell_Home::language((int)$root)===$lang;
        $hubs=HMT_Central_Core::page_pair('cities');
        $pages=$is_index?HMT_Central_Core::page_pair($is_home?'home':'cities')
            :['tr'=>HMT_Registry::verified_page_id($city,'tr'),'en'=>HMT_Registry::verified_page_id($city,'en')];
        $source=(int)($root?:($pages[$lang]??0));
        if(!$source||$source!==(int)($pages[$lang]??0)||pll_get_post_language($source,'slug')!==$lang)return;
        $links=[];
        foreach(['tr'=>'Türkçe','en'=>'English'] as $locale=>$label){
            $id=$locale===$lang?$source:absint(pll_get_post($source,$locale));
            $parent=$is_index?0:(int)($hubs[$locale]??0);
            if(!$id||$id!==(int)($pages[$locale]??0)||(!$is_index&&!$parent)
               ||get_post_type($id)!=='page'||get_post_status($id)!=='publish'||get_post_field('post_password',$id)
               ||pll_get_post_language($id,'slug')!==$locale||(int)get_post_field('post_parent',$id)!==$parent
               ||($locale!==$lang&&absint(pll_get_post($id,$lang))!==$source))continue;
            $url=$is_home&&function_exists('pll_home_url')?pll_home_url($locale):get_permalink($id);
            if($topic&&$url)$url=add_query_arg('hmt_konu',$topic,$url);
            $resolved=apply_filters('hmt_integrated_language_url',null,$url,$city,$topic,$locale);
            if($resolved===false)continue;
            if(is_string($resolved)&&$resolved!=='')$url=$resolved;
            if(!$url)continue;
            $links[]='<a lang="'.esc_attr($locale).'" hreflang="'.esc_attr($locale).'" href="'.esc_url($url).'"'.($lang===$locale?' aria-current="true"':'').'>'.esc_html($label).'</a>';
        }
        if($links)echo '<div class="hmtmotion__languages" aria-label="'.esc_attr($lang==='en'?'Languages':'Diller').'">'.implode('',$links).'</div>';
    }

NEW
);
$s=rr($s,'    public static function editorial_and_ad_slots(', "        \$travel_heading = ",<<<'NEW'
    public static function editorial_and_ad_slots($city,$lang,$topic='province') {
        // Only the province home calls this block. Shared topic providers own their cards.
        if($topic!=='province'||!in_array($lang,['tr','en'],true)||!class_exists('HMT_Central_Core')
           ||!HMT_Central_Core::frontend_render_allowed()||!class_exists('HMT_Registry')
           ||!HMT_Registry::capability($city,'renderer')||!HMT_Registry::verified_page_id($city,$lang))return;
        $is_shared=true;$province_home=true;$en=$lang==='en';
        echo '<section class="hmtmotion__commercial-zones" aria-label="'.esc_attr($en?'Local discoveries and partner links':'Yerel keşifler ve ortaklıklar').'">';
NEW
);
$s=one($s,"\$is_shared = \$city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability(\$city, 'navigation');","\$is_shared=class_exists('HMT_Registry')&&HMT_Registry::capability(\$city,'navigation');");
$s=one($s,"if ((\$city !== 'zonguldak' && !\$is_shared) || !\$root || get_post_status(\$root) !== 'publish'","if (!\$is_shared || !\$root || get_post_status(\$root) !== 'publish'");
save($f,$s);
$a=strpos($s,'    private static function navigation(');$z=strpos($s,'    public static function header(',$a);if($a===false||$z===false)exit(1);
save($b.'/navigation-test.php',"<?php\nclass R84_Test{\n".substr($s,$a,$z-$a)."\npublic static function run(...\$args){self::languages(...\$args);} public static function nav(\$l){return self::navigation(\$l);}\n}\n");
$f=$b.'/1';$s=file_get_contents($f);
$s=one($s,"'www.hellomyturkiye.com','staging.hellomyturkiye.com'","'www.hellomyturkiye.com','staging.hellomyturkiye.com','preview.hellomyturkiye.com'");
save($f,$s);
$f=$b.'/2';$s=file_get_contents($f);
$s=one($s,"add_action('wp_loaded', array('HMT_Registry_Audit', 'seed_staging'));","// Historical staging seed is no longer hooked into this installation.");
$s=one($s,"add_action('wp', array('HMT_Registry_Topic_SEO', 'register_staging_topic_output'), 20);","// Central SEO owns frontend output on every verified site.");
$old=<<<'OLD'
// Legacy administration reports are owned by the Registry on staging.
// Let an active Code Snippets copy register first so activation is a safe rollback.
add_action('plugins_loaded', static function () {
    if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null) {
        return;
    }

    $reports = array(
        'HMT_Province_Template_11' => 'province-template-11.php',
        'HMT_Province_Template_12' => 'province-template-12.php',
        'HMT_Province_Template_13' => 'province-template-13.php',
        'HMT_Province_Template_14' => 'province-template-14.php',
        'HMT_Page_Mapping_V1' => 'page-mapping-10.php',
        'HMT_Page_Mapping_V111' => 'page-mapping-12.php',
    );
    foreach ($reports as $class => $report) {
        $path = __DIR__ . '/includes/mapping-reports/' . $report;
        if (!class_exists($class, false) && is_readable($path)) {
            require_once $path;
        }
    }
}, PHP_INT_MAX);
OLD;
$s=one($s,$old,'// Historical staging reports remain on disk for audit, not in the runtime.');save($f,$s);
$f=$b.'/3';$d=json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);$counts=['image_url'=>0,'topic_url'=>0];
$walk=function(&$v,$k='')use(&$walk,&$counts){
 if(is_array($v)){foreach($v as $n=>&$x)$walk($x,(string)$n);unset($x);return;}
 if(!is_string($v)||!preg_match('~(?:staging|preview)\.hellomyturkiye\.com|/hmt-test/~i',$v))return;
 if(!isset($counts[$k]))throw new RuntimeException('BEKLENMEYEN_ALAN '.$k);
 $p=parse_url($v);$host=strtolower($p['host']??'');
 if(!in_array($host,['staging.hellomyturkiye.com','preview.hellomyturkiye.com','hellomyturkiye.com','www.hellomyturkiye.com'],true)||isset($p['user'])||isset($p['pass']))exit(1);
 $path=preg_replace('~^/hmt-test/~','/',$p['path']??'');
 if($k==='image_url'&&!str_starts_with($path,'/wp-content/uploads/'))throw new RuntimeException('MEDYA_YOLU');
 if($k==='topic_url'&&!preg_match('~^/(?:sehirler|en/cities)/~',$path))throw new RuntimeException('REHBER_YOLU');
 $v=$path.(isset($p['query'])?'?'.$p['query']:'').(isset($p['fragment'])?'#'.$p['fragment']:'');
 $counts[$k]++;
};
$walk($d);if($counts!==['image_url'=>291,'topic_url'=>21]||count($d['provinces'])!==81)throw new RuntimeException('ADRES_SAYISI '.json_encode($counts));
save($f,json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
echo "R84_ADAY_OK | GORSEL_ADRES=291 | REHBER_ADRES=21 | MEDYA_KIMLIKLERI_KORUNDU\n";
PHP
for i in 0 1 2;do "$P" -l "$B/$i";done
"$P" -l "$B/navigation-test.php"
"$P" <<'PHP'
<?php
function pll_get_post_language($id,$f='slug'){return $GLOBALS['pages'][$id]['lang']??'';}
function pll_get_post($id,$l){$key=$GLOBALS['pages'][$id]['key']??'';return $GLOBALS['pairs'][$key][$l]??0;}
function pll_home_url($l){return $GLOBALS['host'].'/home-'.$l;}
function home_url($p='/'){return $GLOBALS['host'].$p;}
function apply_filters($h,$v,...$args){return $v;}
function get_post_type($id){return isset($GLOBALS['pages'][$id])?'page':'';}
function get_post_status($id){return isset($GLOBALS['pages'][$id])?'publish':'';}
function get_post_field($k,$id){return $k==='post_password'?'':($GLOBALS['pages'][$id]['parent']??0);}
function get_permalink($id){return $GLOBALS['host'].'/page-'.$id;}
function absint($n){return abs((int)$n);}
function add_query_arg($k,$v,$u){return $u.'?'.$k.'='.$v;}
function esc_attr($v){return htmlspecialchars((string)$v,ENT_QUOTES);}function esc_html($v){return esc_attr($v);}function esc_url($v){return esc_attr($v);}
class HMT_Central_Core{public static function page_pair($r){return $GLOBALS['pairs'][$r]??[];}}
class HMT_Shell_Home{public static function language($id){return ($GLOBALS['pages'][$id]['key']??'')==='home'?$GLOBALS['pages'][$id]['lang']:'';}}
class HMT_Registry{public static function verified_page_id($c,$l){return $GLOBALS['pairs'][$c][$l]??0;}}
$GLOBALS['pairs']=['home'=>['tr'=>40,'en'=>41],'cities'=>['tr'=>50,'en'=>51]];
foreach($GLOBALS['pairs'] as $k=>$pair)foreach($pair as $l=>$id)$GLOBALS['pages'][$id]=['key'=>$k,'lang'=>$l,'parent'=>0];
$d=json_decode(file_get_contents(getenv('B').'/3'),true,512,JSON_THROW_ON_ERROR);$i=100;
foreach(array_keys($d['provinces']) as $c)foreach(['tr','en'] as $l){$GLOBALS['pairs'][$c][$l]=++$i;$GLOBALS['pages'][$i]=['key'=>$c,'lang'=>$l,'parent'=>$GLOBALS['pairs']['cities'][$l]];}
require getenv('B').'/navigation-test.php';
$n=0;foreach(['https://one.example','https://two.example'] as $host){
 $GLOBALS['host']=$host;
 foreach($GLOBALS['pairs'] as $key=>$pair)foreach($pair as $l=>$id){
  $national=in_array($key,['home','cities'],true);ob_start();R84_Test::run($national?'turkiye':$key,$l,$id,$national?'':'events',$national);$html=ob_get_clean();
  if(substr_count($html,'hreflang=')!==2||strpos($html,$host.'/')===false||(!$national&&substr_count($html,'hmt_konu=events')!==2))exit(1);
  $n++;
 }
}
if($n!==332)exit(1);
echo "R84_TEST_OK | DIL_HOST=$n | SABIT_KIMLIK_YOK\n";
PHP
check
rollback() { for i in 0 1 2 3;do cp -p "$B/$i.original" "${paths[$i]}";done; }
trap rollback EXIT
for i in 0 1 2 3;do mv -f "$B/$i" "${paths[$i]}";if [ "$i" -ne 3 ];then "$P" -l "${paths[$i]}";fi;sha256sum "${paths[$i]}";done
trap - EXIT
echo "R84_OK | YEDEK=$B"
)
