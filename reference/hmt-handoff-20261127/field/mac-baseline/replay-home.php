<?php
// Run adapters against MacBook response bytes, with local WordPress stand-ins.
define('ABSPATH', '/wordpress/');
define('OBJECT','OBJECT');
const BASE = 'https://hellomyturkiye.com/hmt-test';
const ROUTES = [6984=>'/sehirler/zonguldak/',6985=>'/en/cities/zonguldak/',1=>'/sign-in-2/'];
const LISTINGS = [9202=>'Özel Zonguldak Level Hastanesi',9223=>'Ereğli Demir ve Çelik Fabrikaları (Erdemir)',9199=>'Gökmen Eczanesi',9217=>'Topuz Oto Kiralama Rent A Car',9172=>'Dedeman Zonguldak',9157=>'Çatı Cafe'];
$page = 6985;
$_SERVER['REQUEST_URI']='/hmt-test'.ROUTES[$page];
function add_action(...$args) {}
function add_filter(...$args) {}
function add_shortcode(...$args) {}
function register_activation_hook(...$args) {}
function is_admin() {return false;}
function is_preview() {return false;}
function is_main_query() {return true;}
function in_the_loop() {return true;}
function is_page($id) {return $id===$GLOBALS['page'];}
function get_option($key,$default=false) {return ['home'=>BASE,'hmtcb_v13_enabled'=>true][$key]??$default;}
function wp_parse_url($url,$part) {return parse_url($url,$part);}
function home_url($path) {return BASE.$path;}
function get_permalink($id) {return home_url(ROUTES[$id]??'/listing/'.$id.'/');}
function pll_get_post($id,$lang) {return [6984=>6985,6985=>6984][$id]??0;}
function pll_get_post_language($id,$field) {return $id===6985?'en':'tr';}
function get_page_by_path($name,$output,$type) {return get_post(1);}
function get_post($id) {return (object)['ID'=>$id,'post_status'=>'publish','post_type'=>isset(LISTINGS[$id])?'at_biz_dir':'page','post_password'=>''];}
function sanitize_key($key) {return preg_replace('/[^a-z0-9_-]/','',strtolower($key));}
function wp_unslash($v) {return $v;}
function absint($v) {return abs((int)$v);}
function esc_html($v) {return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');}
function esc_attr($v) {return esc_html($v);}
function esc_url($v) {return esc_html($v);}
function taxonomy_exists($v) {return false;}
function get_the_post_thumbnail_url($id,$size) {return false;}
function get_post_meta($id,$key,$single) {return null;}
function get_children($args) {return [];}
function get_the_title($id) {return LISTINGS[$id];}
require '/home/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php';
require '/home/hmt-central-banner/hmt-central-banner.php';
function verify($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
    echo "PASS $name\n";
}
function sources($profile) {
    preg_match_all('~<img\b[^>]*\bsrc="([^"]+)"~',$profile,$hits);
    return $hits[1];
}
$raw = file_get_contents('/mac/home-en-initial.html');
$archivedTR = file_get_contents('/mac/home-tr-initial.html');
$stagedNative = HMT_Central_Banner_Pilot::inject_zonguldak($raw);
$replay = hmth_home_transform($stagedNative);
verify($raw!==$stagedNative && $replay!==$stagedNative, 'MacBook EN source accepts banner and home adapters');
$old = hmth_find($raw,'section','id="hmtip-profile"')['text'];
$new = hmth_find($replay,'section','id="hmtip-profile"')['text'];
$actualTR = hmth_find($archivedTR,'section','id="hmtip-profile"')['text'];
verify(count(sources($actualTR))===5 && sources($new)===sources($actualTR),'five exact TR reference image URLs and order');
preg_match_all('~<(?:p|h3)\b[^>]*>.*?</(?:p|h3)>~s',$old,$before);
preg_match_all('~<(?:p|h3)\b[^>]*>.*?</(?:p|h3)>~s',$new,$after);
verify($before[0]===$after[0], 'existing EN paragraphs and headings preserved');
verify(strpos($replay,'id="hmth-home-faq"')!==false && substr_count($replay,'class="hmth-faq-item"')===4
    && strpos($replay,'class="hmt-hero-login"')!==false,'EN first-response FAQ and hero login on archived layout');
$positions = ['middle','bottom'];
$listed = [];
foreach ($positions as $position) {
    $zone=hmth_find($replay,'section','data-hmtcb-position="'.$position.'"')['text'];
    preg_match_all('~<h3>([^<]+)</h3>~',$zone,$hits);
    $listed=array_merge($listed,$hits[1]);
}
verify($listed===array_values(LISTINGS),'simulated central records keep observed six-business order');
verify(hmth_home_transform($replay)===$replay,'EN archive replay is idempotent');
verify(hmth_profile_en(str_replace('Geography and nature','Different slot',$old))===false,'unknown profile structure fails closed');
$actualHeroTR = hmth_find($archivedTR,'header',hmth_css_class('hmtmotion__cover'))['text'];
$page=6984;
$_SERVER['REQUEST_URI']='/hmt-test'.ROUTES[$page];
$updated=hmth_hero($actualHeroTR,hmth_config(),'tr');
verify(is_string($updated) && strpos($updated,'hmt-zonguldak-ana-kapak-neslihan.jpg')!==false && strpos($updated,'class="hmt-hero-login"')!==false,
    'archived TR hero accepts first HTML cover and login patch');
file_put_contents('/mac/home-en-offline.html',$replay);
