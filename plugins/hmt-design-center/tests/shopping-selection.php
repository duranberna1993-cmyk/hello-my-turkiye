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
function get_option($k,$v=[]){return $v;}
function is_user_logged_in(){return true;}
function current_user_can($c){return true;}
function wp_verify_nonce($s,$a){return $s===$a;}
function wp_unslash($s){return $s;}
function is_main_query(){return true;}
function is_page(){return true;}
function is_feed(){return false;}
function is_preview(){return false;}
function is_embed(){return false;}
function wp_doing_ajax(){return false;}
function is_admin(){return false;}
function in_the_loop(){return true;}
function hmt_dc_enabled(){return true;}
function get_queried_object_id(){return $GLOBALS['id'];}
function get_the_ID(){return get_queried_object_id();}
function get_post($id){return (object)['post_status'=>'publish','post_type'=>'page','post_password'=>''];}
function pll_get_post_language($id,$field){return $GLOBALS['lang'];}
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
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function wp_attachment_is_image($id){return $id>0;}
function wp_get_attachment_image_url($id,$size){return home_url('/media/'.$id);}
function wp_get_attachment_image($id,...$args){return '<img src="/media/'.$id.'">';}
function hmt_dc_shared_merge($base,$data){return array_replace_recursive($base,$data);}
class HMT_IP_Motion_City {static function public_image_attachment($id){return true;}}
class HMT_Central_Core {static function staging_base_path(){return '';}}
class HMT_Registry {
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
require dirname(__DIR__).'/includes/topic-renderer.php';
require dirname(__DIR__).'/includes/shopping-editorial.php';
$_SERVER['REQUEST_METHOD']='GET';$_SERVER['HTTP_HOST']='stage.test';
$paired=true;
foreach (['tr'=>3,'en'=>2] as $lang=>$id) {
 $city='fixture';
 $_SERVER['REQUEST_URI']='/'.$id.'/';
 $_GET=['hmt_konu'=>'shopping','hmt_renderer_preview'=>1,'hmt_renderer_city'=>$city,'hmt_renderer_topic'=>'shopping','hmt_renderer_lang'=>$lang,'_wpnonce'=>"hmt_dc_renderer_preview|shopping|$city|$lang"];
 $ok=true;
 check_shop(hmt_dc_renderer_target('shopping',$city,$lang)===$id,"$lang target");
 check_shop(str_ends_with(hmt_dc_renderer_content('OLD'),'OLD'),"$lang no city data");
 // Unpublished request-local dataset, populated through the actual reader's fixture file.
 $city='fixture-ready';$_GET['hmt_renderer_city']=$city;$_GET['_wpnonce']="hmt_dc_renderer_preview|shopping|$city|$lang";
 $result=hmt_dc_renderer_content('OLD');
 check_shop(substr_count($result,'class="hmtshop-chapter"')===7 && !str_contains($result,'OLD') && str_contains($result,'/media/88'),"$lang legacy to shared");
 $banner=static fn($where)=>'<div class="hmtcb-topic-placement" data-hmtcb-topic="shopping" data-hmtcb-placement="'.$where.'"><div>card</div></div>';
 $result=apply_filters('the_content',str_replace('directory',$banner('top').'directory'.$banner('bottom'),$result));
 check_shop(substr_count($result,'data-hmtcb-placement=')===2 && strpos($result,'placement="top"')<strpos($result,'hmt-shopping-editorial') && strpos($result,'placement="bottom"')<strpos($result,'hmtmotion-more-guides'),"$lang banner order");
 $ok=false;
 check_shop(str_ends_with(hmt_dc_renderer_content('OLD'),'OLD'),"$lang invalid output");
 $_GET['_wpnonce']='broken';
 check_shop(hmt_dc_renderer_content('OLD')==='OLD',"$lang nonce");
}
$paired=false;
check_shop(!hmt_dc_renderer_target('shopping','fixture','en'),'no unverified root');
