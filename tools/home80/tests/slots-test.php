<?php
// Offline fixture. Run on a checkout after applying the patch, never on WordPress itself.
define('ABSPATH', __DIR__.'/');
function add_filter(...$args) {}
function sanitize_key($s) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($s)); }
function absint($v) { return abs((int)$v); }
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function esc_url($v) { return esc_attr($v); }
function hmt_dc_cm_is_valid_media($id) { return $id===42; }
function wp_get_attachment_image_url($id, $size) { return 'https://example.invalid/'.$id.'.webp'; }
function get_option($name,$default) { return $name==='hmt_dc_text_overrides' ? ($GLOBALS['overrides'] ?? []) : $default; }
class HMT_Registry {
    public static function province($city) { return $GLOBALS['sharedProv'] ?? null; }
    public static function card_url($city, $topic) { return ''; }
    public static function catalog() { return ['provinces' => []]; }
}
function check($ok,$label) {
    if (!$ok) { fwrite(STDERR,"FAIL $label\n"); exit(1); }
    echo "OK $label\n";
}
$dir = rtrim($argv[1] ?? '.', '/').'/plugins/hmt-zonguldak-home-refine/includes';
require $dir.'/profile-preview.php';
require $dir.'/home-fields.php';
$prov = ['tr'=>'Örnek','en'=>'Example','homepage'=>[]];
foreach (['tr','en'] as $lang) {
    foreach ([0=>7,5=>7,7=>7,12=>12] as $actual=>$expected) {
        $saved=[];
        for ($i=1;$i<=$actual;$i++) {
            $saved["story_extra-{$i}_title"] = "Title $i";
            $saved["story_extra-{$i}_body"] = "Text $i";
        }
        $GLOBALS['overrides']=['ornek'=>['home'=>['fields'=>[$lang=>$saved]]]];
        $texts=hmth_panel_fields('ornek',$lang,'texts',$prov,$saved);
        $images=hmth_panel_fields('ornek',$lang,'images',$prov,$saved);
        $titles=array_keys(array_filter($texts,fn($v,$k)=>preg_match('/^story_.*_title$/D',$k),ARRAY_FILTER_USE_BOTH));
        $photos=array_keys(array_filter($images,fn($v,$k)=>preg_match('/^story_.*_image$/D',$k),ARRAY_FILTER_USE_BOTH));
        check(count($titles)===$expected+1 && count($photos)===$expected+1, "$lang $actual stories / $expected editable slots plus add row");
        check(array_map(fn($title)=>substr($title,0,-6).'_image',$titles)===$photos, "$lang paired photo and text IDs");
        $fields_ok=true;
        foreach($titles as $titleKey){ $b=substr($titleKey,0,-6); $fields_ok=$fields_ok && isset($texts[$b.'_order'],$images[$b.'_order']); }
        check($fields_ok, "$lang title, body, photo and order are editable");
        $html=hmth_profile_shared('ornek',$lang,hmth_local_profile($prov,'ornek',$lang));
        check(substr_count($html,'id="hmth-story-')===max(7,$actual), "$lang all stories kept");
        check(substr_count($html,'data-fixed="1"')===7, "$lang seven fixed visitor areas");
    }
}
$GLOBALS['sharedProv']=['tr'=>'Örnek','en'=>'Example','shared_guide'=>true,'profile'=>['tr'=>['geography'=>'Coğrafya metni.'],'en'=>[]],'homepage'=>['story_media'=>[]]];
$slots=hmth_story_photo_slots('ornek','tr');
check(count($slots)>=1 && ($slots[0]['default_url']??'x')==='', 'photo-less story keeps an editable slot');
$GLOBALS['overrides']=['ornek'=>['home'=>['fields'=>['tr'=>['story_extra-7_image'=>42]]]]];
$loaded=hmth_local_profile($prov,'ornek','tr');
check(isset(hmth_shared_story_specs($loaded,'tr')['extra-7']), 'photo-first slot retained');
check(strpos(hmth_profile_shared('ornek','tr',$loaded),'42.webp')!==false,'photo-only fixed area keeps its photo');
check(!hmth_shared_story_specs(hmth_local_profile($prov,'ornek','en'),'en'), 'language isolation');
check(!hmth_shared_story_specs(hmth_local_profile($prov,'baska','tr'),'tr'), 'province isolation');
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function remove_accents($s){return strtr($s,['ü'=>'u','ş'=>'s','ı'=>'i','ç'=>'c','ö'=>'o','ğ'=>'g','İ'=>'I']);}
function sanitize_title($s){return sanitize_key(str_replace(' ','-',remove_accents($s)));}
$legacy=<<<'HTML'
<div class="ht-wrapper">
  <section class="ht-hero"><div style="background-image:url('https://images.pexels.com/photos/987/cover.jpg')"></div>
    <span class="ht-badge">Kent sloganı</span><h1>Bursa Rehberi</h1><p>Yerel giriş.</p>
  </section>
  <div class="ht-info-card"><p class="ht-info-text">İle ait kayıtlı metin.</p></div>
  <div class="ht-interest-item">
    <a class="ht-interest-card" onclick="openFullDetail(event, 'kale')" style="background-image:url('https://images.pexels.com/photos/456/kale.jpg')">Kale</a>
  </div>
  <script>var bursaDetails={kale: {title:"Kale Örneği",text:"Aynı kartın açıklaması."}}; throw new Error("do not execute");</script>
  <article class="ht-place-card"><img src="https://images.pexels.com/photos/123/eski.jpg"><h3>Yerel durak</h3><p>Bu durağa ait açıklama.</p></article>
  <div class="ht-district-card"><h4>Nilüfer</h4><p>İlçe açıklaması.</p><a class="ht-dist-site" href="https://www.nilufer.bel.tr/">Site</a></div>
  <div class="ht-district-card"><h4>1. İlçe</h4><p>Sahte yer tutucu.</p></div>
</div>
HTML;
$d=hmth_extract_existing_home($legacy,'Bursa','tr');
check(($d['cover']??'')==='https://images.pexels.com/photos/987/cover.jpg','legacy cover stays with own verified page');
check(count($d['districts']??[])===1 && ($d['districts']['nilufer']['tr']??'')==='İlçe açıklaması.','district text migrated without placeholder');
check(count($d['stories']??[])===2 && isset($d['stories']['legacy-kale']),'literal dynamic and static stories extracted');
check(($d['stories']['legacy-kale'][1]??'')==='Aynı kartın açıklaması.','dynamic story matched to its own card without executing script');
check(($d['stories']['legacy-kale'][2]??'')==='https://images.pexels.com/photos/456/kale.jpg','dynamic story keeps its own photo');
check(hmth_extract_existing_home($legacy,'Adana','tr')===[],'reject wrong city');
check(hmth_extract_existing_home('[hmt_sehir_sayfasi]','Bursa','tr')===[],'never execute old shortcode');
check(hmth_extract_existing_home(str_replace('https://images.pexels.com/photos/987/cover.jpg','https://example.invalid/cover.jpg',$legacy),'Bursa','tr')['cover']==='','reject untrusted image host');
$older=<<<'HTML'
<style>.hmt-dz-hero{height:440px;background:url('https://hellomyturkiye.com/hmt-test/wp-content/uploads/bolu.jpeg') center/cover}</style>
<div class="hmt-duzce-main"><section class="hmt-dz-hero"><h1>Bolu'yu keşfet</h1><p>Şehre ait giriş.</p></section>
<a class="hmt-dz-card" href="/bolu-gezilecek-yerler/"><img src="https://hellomyturkiye.com/hmt-test/wp-content/uploads/abant.jpeg"><div class="hmt-dz-card-body"><h3>Abant</h3><p>Abant açıklaması</p></div></a>
<div class="hmt-dz-district"><a href="/bolu-gezilecek-yerler/"><strong>Mengen</strong><span>Yerel içerik</span><em>Keşfet</em></a></div></div>
HTML;
$older_data=hmth_extract_existing_home($older,'Bolu','tr');
check(($older_data['cover']??'')==='https://hellomyturkiye.com/hmt-test/wp-content/uploads/bolu.jpeg','match legacy CSS hero exactly');
check(count($older_data['stories']??[])===1 && isset($older_data['districts']['mengen']), 'normalize alternate legacy format and district list');
check(hmth_extract_existing_home($older,'Bursa','tr')===[],'alternate layout CSS class never assigns city identity');
$partial=$prov;
$partial['districts']=['Birinci'];
$partial['homepage']['legacy_district_subset']=true;
$partial['homepage']['intro']['tr']='Özgün giriş.';
$partialHtml=hmth_profile_shared('ornek','tr',$partial);
check(strpos($partialHtml,'Bu rehberde yer alan ilçeler')===false,'no generated district list in the intro');
check(strpos($partialHtml,'Özgün giriş.')!==false,'city own intro used with partial district data');
