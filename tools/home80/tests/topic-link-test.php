<?php
// Offline fixture: a single EN topic page is usable; competing pages are not guessed.
define('ABSPATH', __DIR__.'/');
function add_filter(...$args){}
function get_option($n,$d=false){return $d;}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function sanitize_title($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower((string)$s)),'-');}
function remove_accents($s){return $s;}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
$GLOBALS['pair']=['places'=>['tr'=>0,'en'=>0],'history'=>['tr'=>0,'en'=>0],'economy'=>['tr'=>3302,'en'=>3303]];
$GLOBALS['single']=['places'=>701,'history'=>0];
$GLOBALS['ambiguous']=['places'=>false,'history'=>true];
$GLOBALS['posts']=[701=>(object)['post_type'=>'page','post_status'=>'publish','post_password'=>''],
  702=>(object)['post_type'=>'page','post_status'=>'publish','post_password'=>''],
  3303=>(object)['post_type'=>'page','post_status'=>'publish','post_password'=>'']];
$GLOBALS['parents']=[701=>[2348],702=>[999]];
function hmt_dc_topic_page_pair($city,$topic){ return $GLOBALS['pair'][$topic] ?? ['tr'=>0,'en'=>0]; }
function hmt_dc_topic_page_id($city,$topic,$lang,&$ambiguous=null){ $ambiguous=$GLOBALS['ambiguous'][$topic] ?? false; return $GLOBALS['single'][$topic] ?? 0; }
function get_post($id){ return $GLOBALS['posts'][$id] ?? null; }
function pll_get_post_language($id,$field='slug'){ return 'en'; }
function get_post_ancestors($id){ return $GLOBALS['parents'][$id] ?? []; }
class HMT_Registry { public static function verified_page_id($city,$lang){ return $lang==='en'?2348:2168; } }
require '/workspace/plugins/hmt-zonguldak-home-refine/includes/home-fields.php';
check(hmth_existing_home_topic_link('bursa','places','en')===701,'single unambiguous EN page used');
check(hmth_existing_home_topic_link('bursa','history','en')===0,'ambiguous EN topic stays unlinked');
check(hmth_existing_home_topic_link('bursa','economy','en')===3303,'verified pair still wins');
$GLOBALS['single']['places']=702; $GLOBALS['ambiguous']['places']=false;
check(hmth_existing_home_topic_link('bursa','places','en')===0,'EN page outside this root rejected');
