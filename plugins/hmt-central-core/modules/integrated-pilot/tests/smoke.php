<?php
error_reporting(E_ALL);
define('ABSPATH', __DIR__);
$GLOBALS['hooks'] = array();
function add_filter($name,$cb,$priority=10,$accepted=1){$GLOBALS['hooks'][$name][]=$cb;}
function add_action($name,$cb,$priority=10,$accepted=1){$GLOBALS['hooks'][$name][]=$cb;}
function add_shortcode($name,$cb){}
function apply_filters($name,$value,...$args){foreach($GLOBALS['hooks'][$name]??array() as $cb){$value=call_user_func_array($cb,array_merge(array($value),$args));}return $value;}
function post_type_exists($name){return !empty($GLOBALS['directorist']);}
function taxonomy_exists($name){return !empty($GLOBALS['directorist']);}
function absint($v){return abs((int)$v);}
function get_term($id,$taxonomy){return $id===42?(object)array('taxonomy'=>$taxonomy):null;}
function is_wp_error($v){return false;}
function sanitize_title($v){return strtolower(trim($v));}
function pll_is_translated_post_type($name){return !empty($GLOBALS['translated']);}
function get_permalink($id){return 'https://example.org/listing/'.$id;}
function wp_http_validate_url($url){return filter_var($url,FILTER_VALIDATE_URL)!==false;}
function get_the_title($post){return $post->post_title;}
function esc_url_raw($url,$protocols=array()){if(!filter_var($url,FILTER_VALIDATE_URL)){return '';} $scheme=parse_url($url,PHP_URL_SCHEME);return (!$protocols||in_array($scheme,$protocols,true))?$url:'';}
function wp_parse_url($url,$part){return parse_url($url,$part);}
function sanitize_text_field($v){return trim(strip_tags($v));}
class WP_Query{public $posts;public function __construct($args){$GLOBALS['last_query']=$args;$this->posts=array((object)array('ID'=>7,'post_title'=>'Test işletme'));}}
require dirname(__DIR__).'/includes/integrations.php';
function check($value,$name){if(!$value){fwrite(STDERR,'FAIL '.$name."\n");exit(1);} echo 'PASS '.$name."\n";}
HMT_IP_Integrations_070::boot();
check(HMT_IP_Integrations_070::businesses(array(),'zonguldak','tr')===array(),'Directorist disabled');
$GLOBALS['directorist']=true;
check(HMT_IP_Integrations_070::businesses(array(),'zonguldak','tr')===array(),'Missing verified location');
add_filter('hmt_ip_directorist_location_ids',function($x){return array('zonguldak'=>42);});
$rows=HMT_IP_Integrations_070::businesses(array(),'zonguldak','tr');
check(count($rows)===1 && $GLOBALS['last_query']['post_status']==='publish','Verified location and published status');
$GLOBALS['translated']=true;
HMT_IP_Integrations_070::businesses(array(),'zonguldak','en');
check($GLOBALS['last_query']['lang']==='en','Polylang listing language');
add_filter('hmt_ip_verified_affiliate_offers',function($x){return array(array('title'=>'Tur','url'=>'https://tickets.example/tour'),array('title'=>'Kopya','url'=>'https://tickets.example/tour'),array('title'=>'Risk','url'=>'javascript:alert(1)'),array('title'=>'Yabancı','url'=>'https://other.example/tour'));});
check(HMT_IP_Integrations_070::offers(array(),'zonguldak','places','tr')===array(),'Affiliate deny by default');
add_filter('hmt_ip_affiliate_allowed_hosts',function($x){return array('tickets.example');});
$offers=HMT_IP_Integrations_070::offers(array(),'zonguldak','places','tr');
check(count($offers)===1 && $offers[0]['title']==='Tur','HTTPS allowlist, unsafe URL and duplicate rejection');
