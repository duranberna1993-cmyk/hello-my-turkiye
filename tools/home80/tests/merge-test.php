<?php
// Offline fixture: central/panel values win, legacy fills only real gaps.
define('ABSPATH', __DIR__.'/');
$GLOBALS['options']=['blog_public'=>'0','hmt_dc_bulk_home_pairs'=>['ornek'=>['tr'=>100,'en'=>200]]];
$GLOBALS['posts']=[
  100=>(object)['ID'=>100,'post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>1,'post_name'=>'ornek','post_content'=>''],
  200=>(object)['ID'=>200,'post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>2,'post_name'=>'ornek-en','post_content'=>''],
];
function add_filter(...$args){}
function add_action(...$args){}
function get_option($k,$d=false){return $GLOBALS['options'][$k]??$d;}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function sanitize_title($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower(remove_accents((string)$s))),'-');}
function remove_accents($s){return strtr($s,['ü'=>'u','ş'=>'s','ı'=>'i','ç'=>'c','ö'=>'o','ğ'=>'g','İ'=>'I']);}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function get_post($id){return $GLOBALS['posts'][(int)$id]??null;}
function get_permalink($id){return 'https://staging.example/'.$id.'/';}
function hmt_g15_hub_ids(){return ['tr'=>1,'en'=>2];}
function shortcode_exists($s){return $s==='hmt_integrated_province';}
function pll_get_post($id,$lang){return 100===(int)$id ? (int)($lang==='en'?200:100) : (200===(int)$id ? (int)($lang==='tr'?100:200) : 0);}
function pll_get_post_language($id,$field='slug'){return in_array((int)$id,[100,200],true) ? ((int)$id===100?'tr':'en') : '';}
function get_post_meta($id,$key,$single=false){
  return $key==='_elementor_data' ? json_encode([['settings'=>['title'=>'Meta başlık','editor'=>'<p>Meta anlatım.</p>','image'=>['url'=>'https://images.pexels.com/photos/6/meta.jpg']]]]) : '';
}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
class HMT_Central_Core { public static function staging_base_path(){return '/staging';} }
class HMT_Integrated_Pilot_020 { public static function bulk_home_has_source($city){return $city==='ornek';} }
class HMT_Registry {
  public static function province($c){return $c==='ornek'?['tr'=>'Örnek','en'=>'Example','pages'=>['tr'=>100,'en'=>200]]:null;}
  public static function verified_page_id($c,$l){return $c==='ornek'?($l==='tr'?100:200):0;}
  public static function translation_id($c,$l){return $c==='ornek'?($l==='tr'?200:100):0;}
  public static function catalog(){return ['provinces'=>['ornek'=>self::province('ornek'),'baska'=>['tr'=>'Başka','en'=>'Other','pages'=>['tr'=>300,'en'=>301]]]];}
}
$legacy=<<<'HTML'
<div class="ht-wrapper"><section class="ht-hero" style="background-image:url('https://images.pexels.com/photos/9/kapak.jpg')"><span class="ht-badge">Eski slogan</span><h1>Örnek Rehberi</h1><p>Eski giriş.</p></section>
<div class="ht-info-card"><p class="ht-info-text">Yalnız eski kayıtta olan ilçe metni.</p></div>
<article class="ht-place-card"><img src="https://images.pexels.com/photos/8/yer.jpg"><h3>Merkez Hikâye</h3><p>Aynı başlığın eski kopyası gelmemeli.</p></article>
<article class="ht-place-card"><img src="https://images.pexels.com/photos/7/yeni.jpg"><h3>Yeni Hikâye</h3><p>Yalnız eski kayıtta olan anlatım.</p></article>
<div class="ht-district-card"><h4>Bir İlçe</h4><p>İlçe açıklaması.</p></div></div>
HTML;
$GLOBALS['posts'][100]->post_content=$legacy;
require '/workspace/plugins/hmt-zonguldak-home-refine/includes/home-fields.php';
$prov=['tr'=>'Örnek','en'=>'Example','districts'=>[],
  'homepage'=>['intro'=>['tr'=>'Merkez giriş'],'slogan'=>['tr'=>'Merkez slogan'],
    'story_sections'=>['central-1'],'story_headings'=>['tr'=>['central-1'=>'Merkez Hikâye']]],
  'profile'=>['tr'=>['central-1'=>'Merkez gövde']]];
$out=hmth_existing_home_profile($prov,'ornek','tr');
check($out['homepage']['intro']['tr']==='Merkez giriş','central intro kept');
check($out['homepage']['slogan']['tr']==='Merkez slogan','central slogan kept');
check($out['homepage']['legacy_home_cover']==='https://images.pexels.com/photos/9/kapak.jpg','cover filled from legacy');
check(in_array('Yeni Hikâye',array_values($out['homepage']['story_headings']['tr'])),'new legacy story appended');
check(!in_array('Merkez Hikâye',array_values(array_diff_key($out['homepage']['story_headings']['tr'],['central-1'=>1]))),'duplicate legacy title not re-added');
check(count($out['homepage']['district_details'])===1,'districts filled from legacy');
check($out['profile']['tr']['central-1']==='Merkez gövde','central profile body not overwritten');
$sources=hmth_existing_home_sources($GLOBALS['posts'][100]);
$builder=isset($sources['_elementor_data']) ? json_decode($sources['_elementor_data'],true) : [];
check(($builder[0]['settings']['title']??'')==='Meta başlık','stored builder data is read as a source, not executed');
