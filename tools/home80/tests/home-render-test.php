<?php
// Run offline. Exercise the production panel save, profile and response filters.
define('ABSPATH',__DIR__.'/'); define('OBJECT','OBJECT');
function add_filter(...$a){} function add_action(...$a){}
function is_feed(){return false;} function is_embed(){return false;}
function hmt_g15_target_scope(){return $GLOBALS['scope'];}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',$v);}
function sanitize_hex_color($v){return $v;}
function sanitize_textarea_field($v){return trim($v);}
function esc_html($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);} function esc_url($v){return esc_html($v);}
function absint($v){return abs((int)$v);}
function get_option($k,$d=[]){return $GLOBALS['options'][$k]??$d;}
function update_option($k,$v){$GLOBALS['options'][$k]=$v;return true;}
function wp_unslash($s){return $s;} function current_user_can(){return true;}
function check_admin_referer(){} function hmt_dc_cm_strict_city($v){return $v;}
function wp_get_attachment_image_url($id){return "https://example.invalid/$id.webp";}
function hmt_dc_cm_is_valid_media($id){return $id>0;}
function get_queried_object_id(){return 11;}
function get_permalink($id){return 'https://example.invalid/'.$id.'/';}
function home_url($s){return 'https://example.invalid'.$s;}
function trailingslashit($s){return rtrim($s,'/').'/';}
function get_page_by_path(){return null;}
class HMT_Registry {
    static function capability(){return true;}
    static function province($city){return $GLOBALS['scope']['province'];}
    static function verified_page_id(){return 0;}
    static function upper($s){return strtoupper($s);}
    static function card_url(){return '';}
}
require dirname(__DIR__,3).'/plugins/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php';
function verify($ok,$label){if(!$ok)throw new RuntimeException($label);}
function save_home($tab,$patch,$hidden=[],$lang='tr'){
    $saved=hmth_local_fields('sample',$lang);
    $keys=hmth_panel_fields('sample',$lang,$tab,HMT_Registry::province('sample'),$saved);
    verify(!array_diff_key($patch,$keys),'unknown panel field');
    $_POST=['city'=>'sample','hmth_hide'=>$hidden];
    foreach($keys as $k=>$row) $_POST['hmth'][$k]=(string)($patch[$k]??$saved[$k]??'');
    verify(hmth_panel_save('sample',$lang,$tab)['type']==='success','save '.$tab);
}
function page_html($lang,$cta=true){
    $GLOBALS['scope']['lang']=$lang;
    $html=hmth_home_transform('<html><head></head><body class="page"><section class="hmtip hmtip--motion"><header class="hmtmotion__cover"><div class="hmtmotion__covertext"><span class="hmtip__eyebrow">guide</span><h2>Sample</h2><p>old</p><a class="hmtmotion__button" href="#hmtip-profile">Go</a></div></header><section id="hmtip-profile">ORIGINAL</section><section class="hmtcb-zone--middle">upper</section><section id="hmtip-topics">topics</section><section class="hmtcb-zone--bottom">lower</section>'.($cta?'<div class="hmtmotion__businessbanner">join</div>':'').'<footer class="hmtmotion__footer">footer</footer></section></body></html>');
    verify(substr_count($html,'data-fixed="1"')===7 && !str_contains($html,'ORIGINAL'),'seven areas');
    verify(hmth_home_transform($html)===$html,'idempotence');
    return $html;
}
$scope=['city'=>'sample','lang'=>'tr','root_id'=>11,'is_shared'=>true,'is_zonguldak'=>false,'province'=>['tr'=>'Sample','en'=>'Sample','homepage'=>[]]];
if(defined('HMT_HOME_FIXTURE_ONLY')) return;
$empty=page_html('tr');
verify(!str_contains($empty,'<img') && !str_contains($empty,'Şehri tanıyın'),'empty');
page_html('tr',false);
$en=page_html('en');
save_home('texts',['hero'=>'COVER','heading'=>'HEADLINE','intro'=>'INTRO','story_extra-7_title'=>'SEVEN']);
$first=page_html('tr');
verify(substr_count($first,'COVER')===1 && str_contains($first,'HEADLINE') && str_contains($first,'INTRO'),'separate fields');
verify(str_contains($first,'id="hmth-story-extra-7" data-fixed="1"'),'stable sparse slot');
save_home('images',['story_extra-7_image'=>'77']);
verify(substr_count(page_html('tr'),'<img')===1,'one photo');
for($i=1;$i<=23;$i++){
    save_home('texts',["story_extra-{$i}_title"=>"Title $i","story_extra-{$i}_body"=>str_repeat("Body $i ",$i%4+1)]);
}
$images=[];
for($i=1;$i<=7;$i++) $images["story_extra-{$i}_image"]=$i;
save_home('images',$images);
verify(substr_count(page_html('tr'),'<img')===7,'seven photos');
for($i=9;$i<=19;$i+=2) $images["story_extra-{$i}_image"]=$i;
save_home('images',$images);
$mixed=page_html('tr');
verify(substr_count($mixed,'hmth-plain-thumb')===6 && substr_count($mixed,'class="hmth-plain-card ')===16,'mixed');
save_home('images',['story_extra-8_image'=>88]);
verify(substr_count(page_html('tr'),'hmth-plain-thumb')===7,'photo added');
save_home('images',['story_extra-8_image'=>'0']);
verify(page_html('tr')===$mixed,'photo removed');
verify(page_html('en')===$en,'locale isolation');
$scope['province']['homepage']['legacy_story_images']['extra-8']='https://example.invalid/old.jpg';
save_home('images',[],['story_extra-8_image'=>1]);
verify(page_html('tr')===$mixed,'inherited photo hidden');
for($i=24;$i<=30;$i++) save_home('texts',["story_extra-{$i}_title"=>"Title $i"]);
verify(substr_count(page_html('tr'),'class="hmth-plain-card ')===23,'no sixteen-card limit');
echo "OK shared home and panel\n";
if(in_array('--html',$argv??[],true))echo $empty."\n---\n".$mixed;
