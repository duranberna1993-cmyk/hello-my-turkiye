<?php
/** Isolated filter validation, not a live WordPress test. */
define('ABSPATH','/');
function add_filter(...$x) {} function add_action(...$x) {} function add_shortcode(...$x) {}
function esc_url_raw($x,$protocols=array()) { return preg_match('~^https://~',$x) ? $x : ''; }
function wp_parse_url($url,$part) { return parse_url($url,$part); }
function wp_http_validate_url($url) { return filter_var($url,FILTER_VALIDATE_URL) ? $url : false; }
function sanitize_text_field($x) { return strip_tags($x); }
require dirname(__DIR__).'/hmt-integrated-pilot.php';
$c='HMT_Integrated_Pilot_020';
$rows=array(
 array('verified'=>true,'city'=>'zonguldak','lang'=>'tr','district'=>'Çaycuma','title'=>'Doğrulanmış hizmet','url'=>'https://example.org/service'),
 array('verified'=>false,'city'=>'zonguldak','lang'=>'tr','district'=>'Çaycuma','title'=>'Onaysız','url'=>'https://example.org/hidden'),
 array('verified'=>true,'city'=>'bolu','lang'=>'tr','district'=>'Çaycuma','title'=>'Yanlış il','url'=>'https://example.org/bolu'),
 array('verified'=>true,'city'=>'zonguldak','lang'=>'en','district'=>'Çaycuma','title'=>'Yanlış dil','url'=>'https://example.org/en'),
 array('verified'=>true,'city'=>'zonguldak','lang'=>'tr','district'=>'Bilinmeyen','title'=>'Yanlış ilçe','url'=>'https://example.org/no'),
 array('verified'=>true,'city'=>'zonguldak','lang'=>'tr','district'=>'Çaycuma','title'=>'HTTP','url'=>'http://example.org/insecure'),
 array('verified'=>true,'city'=>'zonguldak','lang'=>'tr','district'=>'Çaycuma','title'=>'Doğrulanmış hizmet','url'=>'https://example.org/service')
);
$valid=$c::verified_district_services($rows,array('Merkez','Çaycuma'),'zonguldak','tr');
if(count($valid)!==1 || $valid[0]['district']!=='Çaycuma') { fwrite(STDERR,"FAIL district verification\n"); exit(1); }
echo "PASS verified district only, cross-city/language/unknown/unverified/http/duplicates rejected\n";
if($c::verified_district_services($rows,array('Merkez'),'zonguldak','tr')) { exit(1); }
echo "PASS unlisted district rejected\n";
