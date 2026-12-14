<?php
// Offline fixture: seven fixed photo areas, then the photo-less 4-column cards.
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
require dirname(__DIR__,3).'/plugins/hmt-zonguldak-home-refine/includes/profile-preview.php';
require dirname(__DIR__,3).'/plugins/hmt-zonguldak-home-refine/includes/home-fields.php';

// Empty province: seven real areas still exist, with no invented copy.
$empty=['tr'=>'Boş','en'=>'Empty','homepage'=>[]];
$emptyHtml=hmth_profile_shared('bos','tr',$empty);
check(substr_count($emptyHtml,'data-fixed="1"')===7,'empty province renders seven fixed areas');
check(preg_match_all('~<figure class="hmth-story-photo~',$emptyHtml)===7,'seven photo fields exist even when empty');
check(substr_count($emptyHtml,'<img')===0,'empty photo fields contain no image');
check(strpos($emptyHtml,'hmth-plain-grid')===false,'no plain grid without extra content');
$emptyPanelProv=$empty;
$emptyTexts=hmth_panel_fields('bos','tr','texts',$emptyPanelProv,[]);
$emptyImages=hmth_panel_fields('bos','tr','images',$emptyPanelProv,[]);
foreach(['title','body','official','order'] as $field){
    check(count(array_filter(array_keys($emptyTexts),fn($k)=>preg_match('~^story_.*_'.$field.'$~',$k)))===8,"panel has seven $field fields and an add row");
}
check(count(array_filter(array_keys($emptyImages),fn($k)=>preg_match('~^story_.*_image$~',$k)))===8,'panel has seven image fields and an add row');

// Full province: eight entries, the first seven are fixed, the eighth is a plain card.
$prov=['tr'=>'Örnek','en'=>'Example','districts'=>['Birinci','İkinci'],'profile'=>['tr'=>[
  'geography'=>'Coğrafya metni.','history'=>'Tarih metni.','gastronomy'=>'Mutfak metni.',
  'economy'=>'Ekonomi metni.','life'=>'Yaşam metni.','culture'=>'Kültür metni.','climate'=>'İklim metni.','architecture'=>'Mimari metni.']],
  'homepage'=>['heading'=>['tr'=>'Özgün Tanıtım Başlığı'],'intro'=>['tr'=>'Özgün tanıtım açıklaması.'],
    'story_sections'=>[], 'local_fields'=>['story_wave_official'=>'https://www.example.com/kurum']]];
$html=hmth_profile_shared('ornek','tr',$prov);
check(substr_count($html,'data-fixed="1"')===7,'first seven entries are fixed areas');
check(substr_count($html,'class="hmth-plain-card hmth-plain-card')===1,'eighth entry goes to the plain grid');
check(strpos($html,'Özgün Tanıtım Başlığı')!==false,'city own intro heading used');
check(strpos($html,'Özgün tanıtım açıklaması.')!==false,'city own intro description used');
check(strpos($html,'ilçeden oluşur')===false && strpos($html,'Bu rehberde yer alan ilçeler')===false,'no generated district list');
check(strpos($html,'https://www.example.com/kurum')!==false,'official website rendered');
$bad=$prov; $bad['homepage']['local_fields']['story_wave_official']='http://insecure.example';
check(strpos(hmth_profile_shared('ornek','tr',$bad),'insecure.example')===false,'non-https official link rejected');

// Panel order still moves a fixed area.
$prov['homepage']['local_fields']['story_city_order']=0;
$sorted=hmth_profile_shared('ornek','tr',$prov);
check(strpos($sorted,'hmth-story-city')<strpos($sorted,'hmth-story-wave'),'panel order moves a fixed area');

// Duplicate copy appears once, but the fixed identity remains.
$prov['homepage']['intro']['tr']='Kültür metni.';
$dedup=hmth_profile_shared('ornek','tr',$prov);
check(substr_count($dedup,'Kültür metni.')===1,'copy already used in the intro is not repeated');
check(strpos($dedup,'hmth-story-culture')!==false,'duplicate still keeps its fixed identity');

// The alternating photo layout is gone from the shared stylesheet.
$css=file_get_contents(dirname(__DIR__,3).'/plugins/hmt-zonguldak-home-refine/assets/hmth-home-preview.css');
check(strpos($css,'.hmth-story:nth-child(even) .hmth-story-photo{order')===false,'no alternating photo side rule');

// A partial photo row must never be filled by a text-only card.
foreach (['tr','en'] as $lang) {
    $sample = $empty;
    for ($i=1; $i<=17; $i++) {
        $sample['homepage']['local_fields']["story_extra-{$i}_title"] = "Title $i";
        if ($i%2) $sample['homepage']['legacy_story_images']["extra-$i"] = "https://images.example/$i.jpg";
    }
    $mixed = hmth_profile_shared('sample',$lang,$sample);
    check(substr_count($mixed,'data-fixed="1"')===7,"$lang seven fixed slots");
    preg_match_all('~data-story-group="(photo|text)">(.*?</article>)</div>~s',$mixed,$groups);
    check($groups[1]===['photo','text'],"$lang separate grids in order");
    foreach ([[9,11,13,15,17],[8,10,12,14,16]] as $index=>$expected) {
        preg_match_all('~id="hmth-story-extra-(\d+)"~',$groups[2][$index],$ids);
        check(array_map('intval',$ids[1])===$expected && substr_count($groups[2][$index],'<img')===($index ? 0 : 5),"$lang stable group $index");
    }
}
