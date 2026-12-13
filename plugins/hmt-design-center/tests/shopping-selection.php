<?php
// CLI fixture. No posts, options or public pages created.
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__);
define('WP_PLUGIN_DIR',dirname(__DIR__,2));
define('HMT_DC_DIR',getenv('TEST_DIR').'/');
function add_action(...$args){}
function add_filter($hook,$fn,$priority=10,...$rest){$GLOBALS['hooks'][$hook][$priority][]=$fn;}
function apply_filters($hook,$v,...$args){foreach ($GLOBALS['hooks'][$hook]??[] as $list) foreach($list as $fn)$v=$fn($v,...$args);return $v;}
function sanitize_title($s){return strtolower($s);}
function sanitize_key($s){return strtolower($s);}
function sanitize_file_name($s){return $s;}
function get_option($k,$v=[]){if ($k==='blog_public')return '0';return $k==='hmt_dc_topic_renderer_modes'?($GLOBALS['modes']??[]):$v;}
function is_user_logged_in(){return true;}
function current_user_can($c){return true;}
function wp_verify_nonce($s,$a){return $s===$a;}
function wp_unslash($s){return $s;}
function is_main_query(){return !defined('REST_REQUEST');}
function is_page(){return !defined('REST_REQUEST');}
function is_feed(){return false;}
function is_preview(){return false;}
function is_embed(){return false;}
function wp_doing_ajax(){return false;}
function is_admin(){return false;}
function in_the_loop(){return true;}
function hmt_dc_enabled(){return true;}
function get_queried_object_id(){return $GLOBALS['id'];}
function get_the_ID(){return get_queried_object_id();}
function get_post($id){return (object)['ID'=>$id,'post_name'=>'fixture','post_content'=>'','post_status'=>$GLOBALS['status']??'publish','post_type'=>'page','post_password'=>''];}
function pll_get_post_language($id,$field){return $id===2?'en':'tr';}
function pll_get_post($id,$lang){return $lang==='tr'?1:2;}
function hmt_dc_current_page_context(){return ['shopping',$GLOBALS['city']];}
function hmt_dc_topic_page_pair($c,$t){return ['tr'=>3,'en'=>0];}
function hmt_dc_preview_page_id($t,$c,$l){return $l==='tr'?3:0;}
function get_permalink($id){return 'https://stage.test/'.$id.'/';}
function wp_parse_url($url,$field){return parse_url($url,$field);}
function home_url($s=''){return 'https://stage.test'.$s;}
function plugins_url($s,...$args){return home_url('/'.$s);}
function esc_html($s){return htmlspecialchars($s);}
function esc_url($s){return htmlspecialchars($s);}
function esc_attr($s){return htmlspecialchars($s);}
function add_query_arg($args,$url,$base=null){if ($base) return add_query_arg_single_fixture($args,$url,$base);return $url.'?'.http_build_query($args);}
function wp_attachment_is_image($id){return $id>0;}
function wp_get_attachment_image_url($id,$size){return home_url('/media/'.$id);}
function wp_get_attachment_image($id,...$args){return '<img src="/media/'.$id.'">';}
function hmt_dc_shared_merge($base,$data){return array_replace_recursive($base,$data);}
class HMT_IP_Motion_City {static function public_image_attachment($id){return true;}}
class HMT_Central_Core {static function staging_base_url(){return home_url();} static function staging_base_path(){return '';}}
class HMT_Registry {
 static function catalog(){return ['topics'=>['shopping'=>['tr'=>'Alışveriş','en'=>'Shopping']]];}
 static function province_for_page($id){return $id===3?['','']:[$GLOBALS['city'],$GLOBALS['lang']];}
 static function province($city){return ['tr'=>'Fixture','en'=>'Fixture','shared_guide'=>false];}
 static function verified_page_id($city,$lang){return $lang==='tr'?1:2;}
 static function translation_id($city,$lang){return $GLOBALS['paired']?($lang==='tr'?2:1):0;}
}
function do_shortcode($s){
 if (!apply_filters('hmt_integrated_renderer_selected',false,$GLOBALS['city'],$GLOBALS['lang'],[],'shopping'))return '';
 if (empty($GLOBALS['ok']))return 'legacy';
 return '<section class="hmtip--topic"><header class="hmtip__hero hmtmotion__cover">cover</header><section id="hmtip-topic-guide"><section id="hmtfood-list">directory</section></section><section id="hmtmotion-more-guides"></section><footer class="hmtmotion__footer"></footer></section>';
}
function check_shop($ok,$name){if(!$ok)throw new Exception($name);echo "PASS $name\n";}
function add_shortcode(...$v){}
function register_activation_hook(...$v){}
function is_singular($type){return true;}
function wp_trim_words($v,...$args){return $v;}
function wp_strip_all_tags($v){return strip_tags($v);}
function is_paged(){return false;}
function untrailingslashit($s){return rtrim($s,'/');}
function hmt_dc_city_uses_integrated_topic($city){return $city==='integrated';}
require WP_PLUGIN_DIR.'/hmt-central-registry/includes/class-hmt-topic-seo.php';
require WP_PLUGIN_DIR.'/hmt-central-banner/hmt-central-banner.php';
$route=new ReflectionMethod(HMT_Central_Banner_Pilot::class,'route_topic');
$home=new ReflectionMethod(HMT_Central_Banner_Pilot::class,'city_home_scope');
$query=new ReflectionMethod(HMT_Registry_Topic_SEO::class,'supported_query');
require dirname(__DIR__).'/includes/topic-renderer.php';
require dirname(__DIR__).'/includes/shopping-editorial.php';
$_SERVER['REQUEST_METHOD']='GET';$_SERVER['HTTP_HOST']='stage.test';
$paired=true;
foreach (['tr'=>3,'en'=>2] as $lang=>$id) {
 $city='fixture';
 $_SERVER['REQUEST_URI']='/'.$id.'/';
 $_GET=['hmt_konu'=>'shopping','hmt_renderer_preview'=>'1','hmt_renderer_city'=>$city,'hmt_renderer_topic'=>'shopping','hmt_renderer_lang'=>$lang,'_wpnonce'=>"hmt_dc_renderer_preview|shopping|$city|$lang"];
 $ok=true;
 if ($id===2) {
    check_shop($home->invoke(null,'OLD') && $route->invoke(null,'OLD')==='','missing data keeps home');
    $city='integrated';
    check_shop($route->invoke(null,'OLD')==='shopping','integrated banner preserved');
    $city='fixture';
 }
 check_shop(hmt_dc_renderer_target('shopping',$city,$lang)===$id,"$lang target");
 check_shop(str_ends_with(hmt_dc_renderer_content('OLD'),'OLD'),"$lang no city data");
 // Unpublished request-local dataset, populated through the actual reader's fixture file.
 $city='fixture-ready';$_GET['hmt_renderer_city']=$city;$_GET['_wpnonce']="hmt_dc_renderer_preview|shopping|$city|$lang";
 $result=hmt_dc_renderer_content('OLD');
 check_shop(substr_count($result,'class="hmtshop-chapter"')===7 && !str_contains($result,'OLD') && str_contains($result,'/media/88'),"$lang legacy to shared");
 check_shop($route->invoke(null,$result)==='shopping' && $route->invoke(null,'OLD')==='',"$lang actual output controls banner");
 check_shop($query->invoke(null,$_GET),"$lang signed SEO");
 HMT_Registry_Topic_SEO::register_staging_topic_output();
 check_shop(apply_filters('rank_math/frontend/canonical','private')===false && !apply_filters('pll_rel_hreflang_attributes',['private']) && apply_filters('wp_robots',[])['noindex'],"$lang private links and robots");
 $_GET['extra']='1';
 check_shop(!$query->invoke(null,$_GET),"$lang unknown parameter denied");
 unset($_GET['extra']);
 $banner=static fn($where)=>'<div class="hmtcb-topic-placement" data-hmtcb-topic="shopping" data-hmtcb-placement="'.$where.'"><div>card</div></div>';
 $result=apply_filters('the_content',str_replace('directory',$banner('top').'directory'.$banner('bottom'),$result));
 check_shop(substr_count($result,'data-hmtcb-placement=')===2 && strpos($result,'placement="top"')<strpos($result,'hmt-shopping-editorial') && strpos($result,'placement="bottom"')<strpos($result,'hmtmotion-more-guides'),"$lang banner order");
 $ok=false;
 check_shop(str_ends_with(hmt_dc_renderer_content('OLD'),'OLD'),"$lang invalid output");
 $_GET['_wpnonce']='broken';
 check_shop(!$query->invoke(null,$_GET),"$lang reject invalid signature");
 check_shop(hmt_dc_renderer_content('OLD')==='OLD',"$lang nonce");
}
$paired=false;
check_shop(!hmt_dc_renderer_target('shopping','fixture','en'),'no unverified root');

// Simulated WordPress query, real directory permission, paging and REST callback.
$paired=true;
$city='fixture-ready';
$_GET=['hmt_konu'=>'shopping'];
$hooks=[];
$modes=[$city.'|shopping'=>'shared'];
function add_query_arg_single_fixture($key,$value,$url){return $url.'?'.$key.'='.$value;}
HMT_Registry_Topic_SEO::register_staging_topic_output();
$links=apply_filters('pll_rel_hreflang_attributes',[]);
check_shop(($links['tr']??'')===home_url('/3/') && ($links['en']??'')===home_url('/2/?hmt_konu=shopping'),'clean physical and root URLs');
check_shop(apply_filters('rank_math/frontend/canonical','')===$links['en'],'public canonical');
define('REST_REQUEST',true);
require WP_PLUGIN_DIR.'/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php';
function is_wp_error($v){return false;}
function get_terms($args){return [(object)['term_id'=>1,'slug'=>'fixture-ready']];}
function get_post_meta(...$v){return '';}
function get_the_title($id){return 'fixture';}
class HMT_Registry_Directory {
 static function exclusive_location_query($city){return $city==='fixture-ready'?['taxonomy'=>'at_biz_dir-location']:null;}
}
class WP_Query {
 public $found_posts=65;
 public $posts=[];
 function __construct($args){
    if ($args['post_status']!=='publish' || $args['has_password']!==false || $args['lang']!=='tr') throw new Exception('query scope');
    if (!$args['no_found_rows']) $this->posts=array_slice(range(101,165),$args['offset']??0,$args['posts_per_page']);
 }
}
class WP_REST_Request {
 function __construct(public $args){}
 function get_param($k){return $this->args[$k]??null;}
}
class WP_REST_Response {
 function __construct(public $data,public $status){}
}
class HMT_Zonguldak_Listing_Tier_300 {
 static function render_card($r,$topic,$lang,$extra,$city){echo $lang.'-'.$r['listing_id'].'|';}
}
$bridge=HMT_Directorist_Topic_Bridge_100::class;
foreach (['tr','en'] as $lang) {
 $req=new WP_REST_Request(['city'=>$city,'topic'=>'shopping','lang'=>$lang,'page'=>3]);
 $modes=[];
 $_GET=['hmt_konu'=>'shopping','hmt_renderer_preview'=>'1','hmt_renderer_city'=>$city,'hmt_renderer_topic'=>'shopping','hmt_renderer_lang'=>$lang,'_wpnonce'=>"hmt_dc_renderer_preview|shopping|$city|$lang"];
 check_shop(hmt_dc_renderer_preview_args() && !$bridge::rest_directory($req)->data['total'],"$lang preview grants no REST");
 $modes=[$city.'|shopping'=>'shared'];
 $status='draft';
 check_shop(!$bridge::rest_directory($req)->data['total'],"$lang draft denied");
 $status='publish';
 check_shop($bridge::shared_business_count($city,'shopping',$lang)===65,"$lang published count");
 $out=$bridge::rest_directory($req)->data;
 check_shop($out['total']===65 && $out['pages']===3 && $out['page']===3 && substr_count($out['html'],'|')===17
    && str_starts_with($out['html'],$lang.'-149|') && str_ends_with($out['html'],$lang.'-165|'),"$lang REST last page");
 $req->args['lang']='xx';
 check_shop($bridge::rest_directory($req)->status===400,"$lang invalid language rejected");
}
