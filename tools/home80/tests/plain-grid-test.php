<?php
// Offline fixture: seven photo stories stay separate from the photo-less 4-column cards.
define('ABSPATH', __DIR__.'/');
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function sanitize_title($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower(remove_accents((string)$s))),'-');}
function remove_accents($s){return strtr($s,['ü'=>'u','ş'=>'s','ı'=>'i','ç'=>'c','ö'=>'o','ğ'=>'g','İ'=>'I']);}
function absint($v){return abs((int)$v);}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);}
function esc_url($v){return esc_attr($v);}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function get_option($n,$d=false){return $d;}
function add_filter(...$args){}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
class HMT_Registry {
    public static function card_url($city,$topic){ return 'https://images.example/'.$topic.'.jpg'; }
    public static function card_alt($city,$topic,$lang){ return 'Alt '.$topic; }
    public static function province($city){ return null; }
}
require '/workspace/plugins/hmt-zonguldak-home-refine/includes/profile-preview.php';
require '/workspace/plugins/hmt-zonguldak-home-refine/includes/home-fields.php';
$prov=['tr'=>'Örnek','en'=>'Example','profile'=>['tr'=>[
  'geography'=>'Coğrafya metni.','history'=>'Tarih metni.','gastronomy'=>'Mutfak metni.',
  'economy'=>'Ekonomi metni.','life'=>'Yaşam metni.','culture'=>'Kültür metni.','climate'=>'İklim metni.']],
  'homepage'=>['story_sections'=>[],'intro'=>['tr'=>'Giriş metni.']]];
$html=hmth_profile_shared('ornek','tr',$prov);
check(substr_count($html,'class="hmth-story-photo"')===5,'five stories with a real photo stay in the photo list');
check(substr_count($html,'class="hmth-plain-card')===2,'two photo-less stories move to the plain grid');
check(preg_match('~<div class="hmth-plain-grid">.*hmth-story-culture.*hmth-story-climate.*</div>~s',$html)===1,'plain grid contains the photo-less cards');
check(strpos($html,'hmth-plain-card"><figure')===false && strpos($html,'hmth-plain-card hmth-plain-card--')!==false,'no empty image box in a plain card');
check(substr_count($html,'data-priority="1"')===7,'first seven slots are marked as the priority standard');
$prov['homepage']['local_fields']=['story_city_order'=>0];
$sorted=hmth_profile_shared('ornek','tr',$prov);
check(strpos($sorted,'hmth-story-city')!==false && strpos($sorted,'hmth-story-city')<strpos($sorted,'hmth-story-wave'),'panel order moves a photo story to the front');
unset($prov['homepage']['local_fields']);
$prov['homepage']['intro']['tr']='Kültür metni.';
$dedup=hmth_profile_shared('ornek','tr',$prov);
check(substr_count($dedup,'class="hmth-plain-card')===1,'copy already used in the intro is not repeated as a card');
check(strpos($dedup,'hmth-story-culture')===false,'the repeated culture card is the one omitted');
