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
F="$PWD/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php"
T="$PWD/wp-content/plugins/hmt-directorist-konu-senkronu/includes/enhanced-detail-template.php"
printf '%s  %s\n' '96733cac7cf78e95eca5d6d45bda0850e0b6f778bea7193119bf4974b72343a9' "$F" '6f0577e7af9eed7f423c1e56582696c2a6cae6d628b6dcadd557fcd0cceeb5f7' "$T" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R83-COMMON-BUSINESS.XXXXXXXX")
export B
cp -p "$F" "$B/bridge.original.php";cp -p "$F" "$B/bridge.php"
cp -p "$T" "$B/detail.original.php";cp -p "$T" "$B/detail.php"
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$b,$s);}
function rr($s,$a,$z,$new){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)throw new RuntimeException('BOLUM_ESLESMEDI');return substr_replace($s,$new."\n",$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/bridge.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
        if (!$post || !class_exists('HMT_Registry') || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish'
OLD
,<<<'NEW'
        if (!isset(self::TOPICS[$topic]) || !$post || !class_exists('HMT_Registry') || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish'
NEW
);
$s=one($s,<<<'OLD'
            if (($slug!=='zonguldak' || in_array($topic,array('restaurants','transport'),true)) && preg_match('/^[a-z0-9-]+$/D',$slug) && ($slug==='zonguldak' || !empty(HMT_Registry::province($slug)['shared_guide']))) $cities[]=$slug;
OLD
,<<<'NEW'
            if (preg_match('/^[a-z0-9-]+$/D',$slug) && HMT_Registry::province($slug)
                && HMT_Registry::verified_page_id($slug,'tr') && HMT_Registry::translation_id($slug,'tr')
                && HMT_Registry::verified_page_id($slug,'en') && HMT_Registry::translation_id($slug,'en')) $cities[]=$slug;
NEW
);
$marker='    private static function detail_profile($post_id, $language = \'tr\') {';
$methods=<<<'NEW'
    /** Derive the guide topic only from the actual canonical category hierarchy. */
    private static function listing_topic($post_id) {
        $roots=[];
        foreach(self::source_terms_tr($post_id,'at_biz_dir-category') as $term){
            $seen=[];
            while($term&&!is_wp_error($term)){
                $roots[(string)$term->slug]=true;
                if(!(int)$term->parent||isset($seen[$term->term_id]))break;
                $seen[$term->term_id]=true;$term=get_term((int)$term->parent,'at_biz_dir-category');
            }
        }
        foreach(self::TOPICS as $key=>$cfg)if(isset($roots[$cfg['cat']]))return $key;
        return '';
    }
    /** Shared navigation, verified province URL. Hospitals never get a standalone guide. */
    public static function verified_business_guide_url($city,$topic,$lang) {
        if(!in_array($lang,['tr','en'],true)||!class_exists('HMT_Registry')||!class_exists('HMT_Registry_Guide_Navigation'))return '';
        $id=HMT_Registry::verified_page_id($city,$lang);
        if(!$id||!HMT_Registry::translation_id($city,$lang))return '';
        $key=$topic==='private_hospitals'?'health':($topic==='nature_water_routes'?'beaches':$topic);
        if($key!=='health'&&function_exists('hmt_common_health_keys')&&in_array($key,hmt_common_health_keys(),true)
            && (!function_exists('hmt_common_health_layout_ready')||!hmt_common_health_layout_ready($city,$key)))return '';
        $available=HMT_Registry_Guide_Navigation::available_topics($city,$lang,[$key=>true]);
        if(empty($available[$key]))return '';
        $route=$key;
        if($topic==='nature_water_routes'){
            if(!function_exists('hmt_g15_topic_route'))return '';
            $rule=hmt_g15_topic_route($city,$lang);
            if(!$rule)return '';
            $route=!empty($rule['coastal'])?'beaches':'nature_water_routes';
        }
        $root=get_permalink($id);
        return is_string($root)&&$root!==''?add_query_arg('hmt_konu',$route,$root):'';
    }

NEW;
$s=one($s,$marker,$methods.$marker);
$start=<<<'OLD'
        $city=preg_match('~^hmt-zng-([0-9]{3})-~', (string)$post->post_name, $match)?'zonguldak':(self::shared_accommodation_city($post) ?: self::shared_business_city($post,'restaurants') ?: self::shared_business_city($post,'transport'));
OLD;
$s=rr($s,$start,'        // The existing class defines free/editorial/enhanced status.',<<<'NEW'
        $topic=self::listing_topic($post->ID);
        $city=$topic!==''?self::shared_business_city($post,$topic):'';
        if($city===''||!class_exists('HMT_Zonguldak_Listing_Tier_300'))return [];
        $record=self::record($post,$topic,$city,self::location_terms_tr($post->ID));
        $record['listing_id']=(int)$post->ID;
NEW
);
$s=one($s,<<<'OLD'
        $category=trim((string)$record['category']);
OLD
,<<<'NEW'
        $catalogue=HMT_Registry::topic($topic);
        $topic_label=(string)($catalogue[$language]??($topic==='private_hospitals'?($language==='en'?'Private hospitals':'Özel Hastaneler'):($topic==='nature_water_routes'?($language==='en'?'Nature & Water Routes':'Doğa & Su Rotaları'):$topic_label)));
        $category=trim((string)$record['category']);
NEW
);
$s=rr($s,'    public static function basic_listing_destination(','    public static function redirect_basic_listing()',<<<'NEW'
    public static function basic_listing_destination($post_id, $language = '') {
        if(!self::directory_ready()||!class_exists('HMT_Zonguldak_Listing_Tier_300'))return '';
        $source=self::translation_source($post_id);
        $lang=$language==='en'||($source&&pll_get_post_language($post_id,'slug')==='en')?'en':'tr';
        $post=get_post($source?:(int)$post_id);
        if(!$post||$post->post_type!=='at_biz_dir'||$post->post_status!=='publish'||$post->post_password!=='')return '';
        $topic=self::listing_topic($post->ID);
        $city=$topic!==''?self::shared_business_city($post,$topic):'';
        // A private hospital may be listed, but there is no separate hospital guide.
        if($city===''||$topic==='private_hospitals'||self::detail_profile($post->ID,$lang))return '';
        $url=self::verified_business_guide_url($city,$topic,$lang);
        if($url==='')return '';
        $row=self::record($post,$topic,$city,self::location_terms_tr($post->ID));
        $anchor=sanitize_html_class((string)($row['id']??''));
        return $anchor!==''?$url.'#hmt-zng-'.$anchor:'';
    }
NEW
);
$s=one($s,"wp_safe_redirect(\$destination,302,'HMT Zonguldak Rehberi');","wp_safe_redirect(\$destination,302,'HMT Ortak İşletme Rehberi');");
$s=one($s,"            if (\$city !== 'zonguldak') { \$row['id'] = 'dir-' . \$pid; }\n            \$row['listing_id'] = \$pid;","            // Retain existing card identities regardless of province.\n            \$row['listing_id'] = \$pid;");
save($f,$s);
$f=$b.'/detail.php';$s=file_get_contents($f);
$s=one($s,<<<'OLD'
$city=(string)($business['city']??'zonguldak');
$city_name=$city==='zonguldak'?'Zonguldak':(string)(HMT_Registry::province($city)[$english?'en':'tr']??$city);
$city_url=$city==='zonguldak'?home_url($english?'/en/cities/zonguldak/':'/sehirler/zonguldak/') : get_permalink(HMT_Registry::verified_page_id($city,$english?'en':'tr'));
OLD
,<<<'NEW'
$city=(string)($business['city']??'');
$lang=$english?'en':'tr';$province=HMT_Registry::province($city);$city_id=HMT_Registry::verified_page_id($city,$lang);
if(!$province||!$city_id){status_header(404);return;}
$city_name=(string)($province[$lang]??$city);
$city_url=(string)get_permalink($city_id);
NEW
);
$s=one($s,"\$back=add_query_arg('hmt_konu',\$business['topic'],\$city_url);","\$guide=HMT_Directorist_Topic_Bridge_100::verified_business_guide_url(\$city,\$business['topic'],\$lang);\n\$back=\$guide?:\$city_url;\n\$back_name=\$guide?(\$business['topic']==='private_hospitals'?(\$english?'Healthcare':'Sağlık'):\$business['topic_label']):\$city_name;");
$s=one($s,"(\$city==='zonguldak'?'ZONGULDAK':(method_exists(\"HMT_Registry\",\"upper\")?HMT_Registry::upper(\$city_name,\"tr\"):strtoupper(\$city_name)))","(method_exists(\"HMT_Registry\",\"upper\")?HMT_Registry::upper(\$city_name,\"tr\"):strtoupper(\$city_name))");
$s=one($s,"(\$city==='zonguldak'?'ZONGULDAK':(method_exists(\"HMT_Registry\",\"upper\")?HMT_Registry::upper(\$city_name,\"en\"):strtoupper(\$city_name)))","(method_exists(\"HMT_Registry\",\"upper\")?HMT_Registry::upper(\$city_name,\"en\"):strtoupper(\$city_name))");
$s=one($s,<<<'OLD'
$city==='zonguldak'?$label("Zonguldak'ta bu işletmeyi keşfedin; iletişim ve ulaşım bilgilerini tek yerden inceleyin.", "Explore this business in Zonguldak and find its contact information and directions in one place."):$label($city_name." işletme rehberinde iletişim ve ulaşım bilgilerini tek yerden inceleyin.", "Explore this business in ".$city_name." and find its contact information and directions in one place.")
OLD
,<<<'NEW'
$label($city_name." işletme rehberinde iletişim ve ulaşım bilgilerini tek yerden inceleyin.", "Explore this business in ".$city_name." and find its contact information and directions in one place.")
NEW
);
$s=one($s,<<<'OLD'
$city==='zonguldak'?"Zonguldak'ın":$city_name.' ilinin'
OLD
,<<<'NEW'
$city_name.' ilinin'
NEW
);
$s=one($s,<<<'OLD'
<?php echo esc_html($business['topic_label']); ?></a><span>›</span>
OLD
,<<<'NEW'
<?php echo esc_html($back_name); ?></a><span>›</span>
NEW
);
$s=one($s,<<<'OLD'
$label($business['topic_label'].' rehberine dön','Back to the '.$business['topic_label'].' guide')
OLD
,<<<'NEW'
$label($back_name.' rehberine dön','Back to the '.$back_name.' guide')
NEW
);
save($f,$s);
echo "R83_ADAY_OK\n";
PHP
"$P" -l "$B/bridge.php";"$P" -l "$B/detail.php"
"$P" <<'PHP'
<?php
$b=getenv('B');$s=file_get_contents($b.'/bridge.php');$t=file_get_contents($b.'/detail.php');
foreach(['private static function listing_topic(','public static function verified_business_guide_url(','self::shared_business_city($post,$topic)','HMT_Registry_Directory::listing_belongs_to(','$row[\'listing_id\'] = $pid;'] as $v)if(strpos($s,$v)===false)exit(1);
foreach(['hmt-zng-([0-9]{3})-~\', (string)$post->post_name','home_url($english ? \'/en/cities/zonguldak/\'','Zonguldak\'?home_url'] as $v)if(strpos($s,$v)!==false||strpos($t,$v)!==false)exit(1);
if(strpos($t,'verified_business_guide_url(')===false||strpos($s,"\$topic==='private_hospitals'||self::detail_profile")===false)exit(1);
echo "R83_KAYNAK_SOZLESME_OK | TEK_IL_KILIDI_YOK | HASTANE_AYRI_SAYFA_YOK\n";
PHP
"$P" <<'PHP'
<?php
$b=getenv('B');$s=file_get_contents($b.'/bridge.php');
if(!preg_match_all("~'([a-z_]+)'\s*=>\s*array\('cat'=>'([a-z0-9-]+)'\)~",$s,$m,PREG_SET_ORDER))exit(1);
$topics=[];foreach($m as $v)$topics[$v[1]]=['cat'=>$v[2]];if(count($topics)!==20)exit(1);
function part($s,$a,$z){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)exit(1);return substr($s,$i,$j-$i);}
$src="<?php\nfinal class R83_Logic{const TOPICS=".var_export($topics,true)."; const TRANSLATION_SOURCE='source';\n".part($s,'    private static function shared_business_city(','    private static function legacy_number(').part($s,'    private static function listing_topic(','    private static function detail_profile(').<<<'CODE'
private static function source_terms_tr($id,$tax){return $GLOBALS['cat_terms'];}
private static function location_terms_tr($id){return $GLOBALS['loc_terms'];}
public static function scope($p){$t=self::listing_topic($p->ID);return [$t,self::shared_business_city($p,$t)];}
}
CODE;
if(file_put_contents($b.'/logic.php',$src)!==strlen($src))exit(1);
PHP
"$P" -l "$B/logic.php"
"$P" <<'PHP'
<?php
function is_wp_error($v){return false;}
function get_term($id,$tax){return $GLOBALS['terms'][$tax][$id]??null;}
function pll_get_post_language($id,$f='slug'){return 'tr';}
function get_post_meta($id,$k,$single){return '';}
function get_permalink($id){return $GLOBALS['host'].'/'.$id;}
function add_query_arg($k,$v,$url){return $url.'?'.$k.'='.$v;}
function hmt_common_health_keys(){return ['health','medical','private_clinics','pharmacies','dentistry','psychology','opticians','hearing_aids'];}
function hmt_common_health_layout_ready($city,$key){return $GLOBALS['health_ready'];}
function hmt_g15_topic_route($city,$lang){return ['coastal'=>in_array($city,$GLOBALS['coastal'],true)];}
class HMT_Registry{
 public static function province($slug){return $GLOBALS['catalog']['provinces'][$slug]??null;}
 public static function verified_page_id($slug,$lang){return $GLOBALS['page_ids'][$slug][$lang]??0;}
 public static function translation_id($slug,$lang){return self::verified_page_id($slug,$lang);}
}
class HMT_Registry_Directory{public static function listing_belongs_to($city,$id){return $GLOBALS['belongs']===$city;}}
class HMT_Registry_Guide_Navigation{public static function available_topics($c,$l,$keys){return $GLOBALS['available']?$keys:[];}}
$GLOBALS['catalog']=json_decode(file_get_contents('wp-content/plugins/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR);
$GLOBALS['coastal']=$GLOBALS['catalog']['topic_routing_rules']['coastal_provinces']??[];
$i=100;foreach(array_keys($GLOBALS['catalog']['provinces']) as $city)foreach(['tr','en'] as $lang)$GLOBALS['page_ids'][$city][$lang]=++$i;
require getenv('B').'/logic.php';
$GLOBALS['host']='https://portable.example';$GLOBALS['available']=true;$GLOBALS['health_ready']=true;
$post=(object)['ID'=>1,'post_type'=>'at_biz_dir','post_status'=>'publish','post_password'=>'','post_name'=>'ordinary-business'];
$n=0;
foreach(array_keys($GLOBALS['catalog']['provinces']) as $city)foreach(R83_Logic::TOPICS as $topic=>$cfg){
 $root=(object)['term_id'=>1,'parent'=>0,'slug'=>$cfg['cat']];$child=(object)['term_id'=>2,'parent'=>1,'slug'=>'child'];
 $loc=(object)['term_id'=>11,'parent'=>0,'slug'=>$city];$district=(object)['term_id'=>12,'parent'=>11,'slug'=>'district'];
 $GLOBALS['terms']=['at_biz_dir-category'=>[1=>$root,2=>$child],'at_biz_dir-location'=>[11=>$loc,12=>$district]];
 $GLOBALS['cat_terms']=[$child];$GLOBALS['loc_terms']=[$district];$GLOBALS['belongs']=$city;
 if(R83_Logic::scope($post)!==[$topic,$city])exit(1);
 foreach(['tr','en'] as $lang)if(strpos(R83_Logic::verified_business_guide_url($city,$topic,$lang),$GLOBALS['host'].'/')!==0)exit(1);
 $n++;
}
$GLOBALS['belongs']='wrong';if(R83_Logic::scope($post)[1]!=='')exit(1);
$GLOBALS['health_ready']=false;if(R83_Logic::verified_business_guide_url('zonguldak','medical','tr')!=='')exit(1);
if(strpos(R83_Logic::verified_business_guide_url('zonguldak','private_hospitals','en'),'hmt_konu=health')===false)exit(1);
$GLOBALS['available']=false;if(R83_Logic::verified_business_guide_url('zonguldak','restaurants','tr')!=='')exit(1);
if($n!==1620)exit(1);
echo "R83_TEST_OK | IL_KONU=$n | DIL=3240 | YANLIS_IL_VE_HAZIR_OLMAYAN_REHBER_RED_OK\n";
PHP
printf '%s  %s\n' '96733cac7cf78e95eca5d6d45bda0850e0b6f778bea7193119bf4974b72343a9' "$F" '6f0577e7af9eed7f423c1e56582696c2a6cae6d628b6dcadd557fcd0cceeb5f7' "$T" | sha256sum -c -
rollback() { cp -p "$B/bridge.original.php" "$F";cp -p "$B/detail.original.php" "$T"; }
trap rollback EXIT
mv -f "$B/bridge.php" "$F";mv -f "$B/detail.php" "$T"
"$P" -l "$F";"$P" -l "$T";sha256sum "$F" "$T"
trap - EXIT
echo "R83_OK | YEDEK=$B"
)
