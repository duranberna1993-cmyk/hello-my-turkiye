<?php
// Offline fixture; tests the real functions with minimal WordPress stand-ins.
define('ABSPATH', __DIR__.'/');
const IDS = ['duzce'=>['tr'=>11,'en'=>12],'bartin'=>['tr'=>21,'en'=>22],'zonguldak'=>['tr'=>31,'en'=>32]];
$GLOBALS['options']=['blog_public'=>'0','hmt_dc_topic_renderer_modes'=>['duzce|shopping'=>'shared']];
$GLOBALS['posts']=[];
foreach(IDS as $city=>$pair) foreach($pair as $lang=>$id) {
    $GLOBALS['posts'][$id]=(object)['post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>$lang==='tr'?1:2,'post_name'=>$city,'language'=>$lang,'pair'=>$pair];
}
$GLOBALS['posts'][22]->post_password='test';
$GLOBALS['purged']=[];
$GLOBALS['admin']=true;
class HMT_Central_Core { public static function staging_base_path(){return '/staging';} }
class HMT_Integrated_Pilot_020 { public static function bulk_home_has_source($city) {return isset(IDS[$city]);} }
class HMT_Registry {
    public static function verified_page_id($c,$l){return IDS[$c][$l]??0;}
    public static function translation_id($c,$l){return IDS[$c][$l==='tr'?'en':'tr']??0;}
    public static function catalog(){return ['provinces'=>IDS];}
    public static function province($c){return isset(IDS[$c])?['tr'=>$c,'en'=>$c]:[];}
}
function get_option($k,$d=false){return $GLOBALS['options'][$k]??$d;}
function update_option($k,$v,$autoload){$GLOBALS['options'][$k]=$v;return true;}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower($v));}
function sanitize_title($v){return sanitize_key($v);}
function hmt_g15_hub_ids(){return ['tr'=>1,'en'=>2];}
function shortcode_exists($s){return $s==='hmt_integrated_province';}
function pll_get_post_language($id,$f){return $GLOBALS['posts'][$id]->language??'';}
function pll_get_post($id,$l){return $GLOBALS['posts'][$id]->pair[$l]??0;}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function get_permalink($id){return isset($GLOBALS['posts'][$id])?'https://staging.example.invalid/'.$id.'/':false;}
function is_admin(){return true;}
function current_user_can($cap){return $GLOBALS['admin'] && $cap==='manage_options';}
function check_admin_referer($action,$field){if($action!=='hmth_bulk_home'||$field!=='hmth_bulk_home_nonce') throw new Exception('Wrong nonce scope');}
function add_filter(...$args){}
function add_action(...$args){}
function do_action($a,$url){if($a==='litespeed_purge_url') $GLOBALS['purged'][]=$url;}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
$root=rtrim($argv[1]??'.','/').'/plugins';
require $root.'/hmt-zonguldak-home-refine/includes/home-fields.php';
require $root.'/hmt-design-center/includes/topic-renderer.php';
[$ready,$waiting]=hmth_bulk_home_audit();
check(array_keys($ready)===['duzce'] && array_keys($waiting)===['bartin'],'validated pair only; Zonguldak excluded');
check(hmt_dc_renderer_mode('duzce','home')==='legacy','default off');
$before=serialize($GLOBALS['posts']);
$GLOBALS['admin']=false;
check(hmth_bulk_home_save('on')['type']==='error' && !hmth_bulk_home_selection(),'no non-admin write');
$GLOBALS['admin']=true;
check(hmth_bulk_home_save('on')['type']==='success','one bulk action');
check(hmt_dc_renderer_mode('duzce','home')==='shared' && hmt_dc_renderer_mode('bartin','home')==='legacy','only ready home pair switched');
check(hmt_dc_renderer_mode('zonguldak','home')==='legacy' && hmt_dc_renderer_mode('duzce','shopping')==='shared' && hmt_dc_renderer_mode('duzce','restaurants')==='legacy','no change to Zonguldak or other templates');
check(count($GLOBALS['purged'])===2 && serialize($GLOBALS['posts'])===$before,'two target purges and no post writes');
$GLOBALS['options']['blog_public']='1';
check(hmt_dc_renderer_mode('duzce','home')==='legacy' && hmth_bulk_home_save('off')['type']==='error','no indexable-site switch');
$GLOBALS['options']['blog_public']='0';
check(hmth_bulk_home_save('off')['type']==='success' && hmt_dc_renderer_mode('duzce','home')==='legacy' && hmt_dc_renderer_mode('duzce','shopping')==='shared','manual prior mode restored, other topic unchanged');
check(count($GLOBALS['purged'])===4 && serialize($GLOBALS['posts'])===$before,'target-only rollback and no post writes');
