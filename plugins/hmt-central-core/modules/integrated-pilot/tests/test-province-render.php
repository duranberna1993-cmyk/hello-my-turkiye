<?php
/** Isolated WordPress-like render regression, not a live WordPress integration test. */
define('ABSPATH', '/');
$GLOBALS['hmt_admin'] = false;
$GLOBALS['hmt_filter_ids'] = array();
function add_filter(...$x) {} function add_shortcode(...$x) {} function add_action(...$x) {}
function sanitize_title($x) { return strtolower(trim((string)$x)); }
function sanitize_key($x) { return strtolower(trim((string)$x)); }
function current_user_can($x) { return $GLOBALS['hmt_admin']; }
function shortcode_atts($defaults,$atts,$tag='') { return array_merge($defaults,$atts); }
function is_singular($x) { return false; }
function is_preview() { return false; }
function wp_enqueue_style($x) {} function wp_enqueue_script($x) {}
function esc_attr($x) { return htmlspecialchars((string)$x, ENT_QUOTES); }
function esc_html($x) { return htmlspecialchars((string)$x, ENT_QUOTES); }
function esc_url($x) { return htmlspecialchars((string)$x, ENT_QUOTES); }
function absint($x) { return abs((int)$x); }
function wp_attachment_is_image($x) { return false; }
function apply_filters($tag,$value,...$args) {
    if ($tag === 'hmt_integrated_topic_page_id') return $GLOBALS['hmt_filter_ids'][$args[0].'|'.$args[1].'|'.$args[2]] ?? 0;
    return $value;
}
function get_post_status($id) { return in_array($id, array(101, 6984, 6985), true) ? 'publish' : 'draft'; }
function get_post_field($field,$id) { return get_post($id)->$field ?? ''; }
function get_post($id) {
    return (object) array('ID'=>$id, 'post_type'=>'page', 'post_status'=>get_post_status($id), 'post_password'=>'',
        'post_parent'=>$id===6984 ? 1738 : ($id===6985 ? 1519 : 6984));
}
function get_post_ancestors($post) { return array($post->post_parent); }
function get_post_type($id) { return $id === 101 ? 'page' : 'post'; }
function pll_get_post_language($id,$format) { return $id === 6985 ? 'en' : 'tr'; }
function get_permalink($id) { return 'https://example.test/page-'.$id; }
function post_type_exists($x) { return false; }
function plugins_url($x,$y) { return 'https://example.test/'.$x; }
function verify($condition,$name) { if (!$condition) { fwrite(STDERR,"FAIL: $name\n"); exit(1); } echo "PASS: $name\n"; }
class HMTMockBridge {
    public $mode='approved';
    public function province($slug) { return in_array($slug,array('zonguldak','bolu'),true) ? array('name'=>ucfirst($slug)) : null; }
    public function provinces() { return array(); }
    public function topics() {
        $items=array(); for($i=1;$i<=21;$i++) $items[]=array('key'=>'topic'.$i,'tr'=>'Konu '.$i,'en'=>'Topic '.$i);
        return $items;
    }
    public function content($city,$topic,$lang) {
        if ($topic==='topic1') return array('summary'=>'VISIBLE-SUMMARY','editorial_status'=>'approved','city'=>$city,'topic'=>$topic,'lang'=>$lang);
        if ($topic==='topic2') return array('summary'=>'DRAFT-SECRET','editorial_status'=>'draft','city'=>$city,'topic'=>$topic,'lang'=>$lang);
        if ($topic==='topic3') return array('summary'=>'WRONG-CITY-SECRET','editorial_status'=>'approved','city'=>'bolu','topic'=>$topic,'lang'=>$lang);
        if ($topic==='topic4') return array('summary'=>'WRONG-LANG-SECRET','editorial_status'=>'approved','city'=>$city,'topic'=>$topic,'lang'=>'en');
        return null;
    }
    public function affiliate_offers($city,$topic,$lang) { return array(); }
}
$GLOBALS['hmt_mock_bridge']=new HMTMockBridge();
function hmt_bridge() { return $GLOBALS['hmt_mock_bridge']; }
require dirname(__DIR__).'/hmt-integrated-pilot.php';
$klass='HMT_Integrated_Pilot_020';
$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'tr'));
verify(substr_count($html,'class="hmtip__card"')===21,'21 cards rendered');
verify(strpos($html,'VISIBLE-SUMMARY')!==false,'approved content visible');
verify(strpos($html,'DRAFT-SECRET')===false,'draft hidden');
verify(strpos($html,'WRONG-CITY-SECRET')===false,'cross-city record hidden');
verify(strpos($html,'WRONG-LANG-SECRET')===false,'cross-language record hidden');
verify(strpos($html,'Konu 1')!==false,'Turkish label');
verify(strpos($html,'Konuyu incele')===false,'unmapped page not linked');
$GLOBALS['hmt_filter_ids']['zonguldak|topic1|tr']=101;
$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'tr'));
verify(strpos($html,'https://example.test/page-101')!==false,'explicit published mapped page linked');
$GLOBALS['hmt_filter_ids']['zonguldak|topic2|tr']=102;
$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'tr'));
verify(strpos($html,'page-102')===false,'draft mapping not linked');
$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'en'));
verify(substr_count($html,'class="hmtip__card"')===21,'21 English cards rendered');
verify(strpos($html,'Topic 1')!==false,'English label');
verify(strpos($html,'page-101')===false,'TR mapped page not linked in EN');
verify($klass::shortcode(array('province'=>'zonguldak','lang'=>'tr','preview'=>'yes'))==='','unauthorized preview blocked');
$GLOBALS['hmt_admin']=true;
$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'tr','preview'=>'yes'));
verify(strpos($html,'DRAFT-SECRET')!==false,'admin preview shows draft');
verify(strpos($html,'WRONG-CITY-SECRET')===false,'admin preview also blocks cross-city');
verify($klass::shortcode(array('province'=>'unknown','lang'=>'tr'))!=='','unknown city gets admin diagnostic');
verify($klass::matches_requested_scope(array('city'=>'zonguldak','topic'=>'topic1','lang'=>'tr'),'zonguldak','topic1','tr'),'matching scope accepted');
verify(!$klass::matches_requested_scope(array('city'=>'bolu'),'zonguldak','topic1','tr'),'mismatched scope rejected');

$html=$klass::shortcode(array('province'=>'zonguldak','lang'=>'tr'));
verify(substr_count($html,'data-hmt-district=')===8,'eight in-page district controls');
verify(strpos($html,'aria-pressed="false"')!==false,'district controls expose pressed state');
verify(strpos($html,'il genelini kapsar')!==false,'district scope disclaimer visible');
verify(strpos($html,'/ilceler/')===false,'no invented district links');
