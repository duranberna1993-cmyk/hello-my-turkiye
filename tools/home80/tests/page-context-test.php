<?php
// Offline fixture for physical topic resolution, including historical EN parents.
define('ABSPATH', __DIR__.'/');
$GLOBALS['roots']=['bursa'=>['tr'=>100,'en'=>200],'bolu'=>['tr'=>110,'en'=>210],'izmir'=>['tr'=>120,'en'=>220]];
$GLOBALS['children']=[
  100=>[(object)['ID'=>101,'post_name'=>'bursa-gezilecek-yerler','post_password'=>'']],
  110=>[(object)['ID'=>111,'post_name'=>'bolu-gezilecek-yerler','post_password'=>'']],
  120=>[(object)['ID'=>121,'post_name'=>'izmir-gezilecek-yerler-1','post_password'=>''],(object)['ID'=>122,'post_name'=>'izmir-gezilecek-yerler-2','post_password'=>'']],
];
$GLOBALS['posts']=[];
foreach([101=>['tr',201],111=>['tr',211],121=>['tr',221],122=>['tr',222]] as $tr=>$row){
  $GLOBALS['posts'][$tr]=(object)['ID'=>$tr,'post_type'=>'page','post_status'=>'publish','post_password'=>'','post_name'=>'x'];
}
$GLOBALS['pll']=[101=>['tr'=>101,'en'=>201],201=>['tr'=>101,'en'=>201],111=>['tr'=>111,'en'=>0],121=>['tr'=>121,'en'=>221],221=>['tr'=>121,'en'=>221],122=>['tr'=>122,'en'=>222],222=>['tr'=>122,'en'=>222]];
foreach([201=>'en',221=>'en',222=>'en'] as $id=>$lang) $GLOBALS['posts'][$id]=(object)['ID'=>$id,'post_type'=>'page','post_status'=>'publish','post_password'=>'','post_name'=>'x'];
$GLOBALS['langs']=[101=>'tr',201=>'en',111=>'tr',121=>'tr',221=>'en',122=>'tr',222=>'en'];
function sanitize_title($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower(remove_accents((string)$s))),'-');}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function remove_accents($s){return strtr($s,['ü'=>'u','ş'=>'s','ı'=>'i','ç'=>'c','ö'=>'o','ğ'=>'g','İ'=>'I']);}
function hmt_dc_design_topics(){return ['places'=>'Gezilecek Yerler']; }
function get_pages($args){
  $root=(int)($args['child_of']??0);
  return $GLOBALS['children'][$root]??[];
}
function get_post($id){return $GLOBALS['posts'][(int)$id]??null;}
function pll_get_post($id,$lang){return $GLOBALS['pll'][(int)$id][$lang]??0;}
function pll_get_post_language($id,$field='slug'){return $GLOBALS['langs'][(int)$id]??'';}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
class HMT_Registry {
  public static function verified_page_id($city,$lang){return $GLOBALS['roots'][$city][$lang]??0;}
  public static function topic($key){return null;}
}
require '/workspace/plugins/hmt-design-center/includes/page-context.php';
check(hmt_dc_topic_page_id('bursa','places','tr')===101,'direct TR child resolved');
check(hmt_dc_topic_page_id('bursa','places','en')===201,'EN page under historical parent resolved through reciprocal pair');
check(hmt_dc_topic_page_pair('bursa','places')===['tr'=>101,'en'=>201],'pair is mutual for bursa');
check(hmt_dc_topic_page_id('bolu','places','en')===0,'missing reciprocal EN pair is not guessed');
check(hmt_dc_topic_page_id('izmir','places','en')===0,'two competing EN pages stay ambiguous');
check(hmt_dc_topic_page_pair('izmir','places')===['tr'=>0,'en'=>0],'ambiguous pair reported as absent');
